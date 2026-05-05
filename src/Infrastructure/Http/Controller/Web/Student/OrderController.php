<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Student;

use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Infrastructure\Security\Voter\EnrollmentVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/student')]
#[IsGranted('ROLE_USER')]
final class OrderController extends AbstractController
{
    public function __construct(
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly PaymentRepositoryInterface    $paymentRepository,
    ) {}

    #[Route('/orders', name: 'student_orders', methods: ['GET'])]
    public function index(): Response
    {
        /** @var User $user */
        $user        = $this->getUser();
        $enrollments = $this->enrollmentRepository->findByStudent($user->getId());

        // Map payment data by enrollmentId for efficient template access
        $payments = [];
        foreach ($enrollments as $enrollment) {
            $payment = $this->paymentRepository->findByEnrollmentId($enrollment->getId());
            if ($payment !== null) {
                $payments[$enrollment->getId()] = $payment;
            }
        }

        return $this->render('student/orders.html.twig', [
            'enrollments' => $enrollments,
            'payments'    => $payments,
        ]);
    }

    #[Route('/orders/{enrollmentId}', name: 'student_order_show', methods: ['GET'])]
    public function show(string $enrollmentId): Response
    {
        $enrollment = $this->enrollmentRepository->findById($enrollmentId);
        if ($enrollment === null) {
            throw $this->createNotFoundException('Inscription introuvable.');
        }

        $this->denyAccessUnlessGranted(EnrollmentVoter::VIEW, $enrollment);

        $payment = $this->paymentRepository->findByEnrollmentId($enrollmentId);

        return $this->render('student/order_show.html.twig', [
            'enrollment' => $enrollment,
            'payment'    => $payment,
        ]);
    }
}
