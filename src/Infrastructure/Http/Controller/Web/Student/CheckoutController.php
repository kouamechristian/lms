<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Student;

use App\Application\Payment\Service\PaymentService;
use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Infrastructure\Security\Voter\EnrollmentVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/checkout')]
#[IsGranted('ROLE_USER')]
final class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly CourseRepositoryInterface    $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly PaymentService               $paymentService,
    ) {}

    // ── Show checkout page ────────────────────────────────────────────────────

    #[Route('/{courseId}', name: 'checkout_show', methods: ['GET'])]
    public function show(string $courseId): Response
    {
        $course = $this->findCourse($courseId);

        /** @var User $user */
        $user = $this->getUser();

        if ($this->enrollmentRepository->isStudentEnrolled($user->getId(), $course->getId())) {
            $this->addFlash('info', 'Vous êtes déjà inscrit à ce cours.');
            return $this->redirectToRoute('student_learn', ['courseId' => $courseId]);
        }

        return $this->render('checkout/show.html.twig', ['course' => $course]);
    }

    // ── Process payment ───────────────────────────────────────────────────────

    #[Route('/{courseId}', name: 'checkout_process', methods: ['POST'])]
    public function process(string $courseId, Request $request): Response
    {
        $course = $this->findCourse($courseId);

        if (!$this->isCsrfTokenValid('checkout_' . $courseId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        $paymentData = [
            'card_number' => $request->request->getString('card_number'),
            'card_name'   => $request->request->getString('card_name'),
            'card_expiry' => $request->request->getString('card_expiry'),
            'card_cvc'    => $request->request->getString('card_cvc'),
        ];

        try {
            $result = $this->paymentService->purchase($user, $course, $paymentData);

            if ($result->success) {
                return $this->redirectToRoute('checkout_success', [
                    'enrollmentId' => $result->enrollmentId,
                ]);
            }

            return $this->redirectToRoute('checkout_failure', [
                'courseId' => $courseId,
                'error'    => $result->errorMessage,
            ]);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('checkout_show', ['courseId' => $courseId]);
        }
    }

    // ── Success page ──────────────────────────────────────────────────────────

    #[Route('/success/{enrollmentId}', name: 'checkout_success', methods: ['GET'])]
    public function success(string $enrollmentId): Response
    {
        $enrollment = $this->enrollmentRepository->findById($enrollmentId);
        if ($enrollment === null) {
            throw $this->createNotFoundException('Inscription introuvable.');
        }

        $this->denyAccessUnlessGranted(EnrollmentVoter::VIEW, $enrollment);

        return $this->render('checkout/success.html.twig', ['enrollment' => $enrollment]);
    }

    // ── Failure page ──────────────────────────────────────────────────────────

    #[Route('/failure/{courseId}', name: 'checkout_failure', methods: ['GET'])]
    public function failure(string $courseId, Request $request): Response
    {
        $course = $this->findCourse($courseId);

        return $this->render('checkout/failure.html.twig', [
            'course' => $course,
            'error'  => $request->query->getString('error', 'Paiement refusé.'),
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function findCourse(string $id): Course
    {
        try {
            $courseId = CourseId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Identifiant invalide.');
        }

        $course = $this->courseRepository->findById($courseId);
        if ($course === null || !$course->isPublished()) {
            throw $this->createNotFoundException('Cours introuvable.');
        }

        return $course;
    }
}
