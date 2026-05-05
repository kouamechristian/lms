<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Student;

use App\Application\Progress\Service\ProgressService;
use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Enrollment\ValueObject\EnrollmentStatus;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/learn')]
#[IsGranted('ROLE_USER')]
final class LearnController extends AbstractController
{
    public function __construct(
        private readonly CourseRepositoryInterface    $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly ProgressService             $progressService,
    ) {}

    #[Route('/{courseId}', name: 'student_learn', methods: ['GET'])]
    public function index(string $courseId): Response
    {
        $course     = $this->findCourse($courseId);
        $enrollment = $this->requireEnrollment($course);

        if ($enrollment === null) {
            $this->addFlash('warning', 'Vous devez être inscrit pour accéder à ce cours.');
            return $this->redirectToRoute('checkout_show', ['courseId' => $courseId]);
        }

        /** @var User $user */
        $user = $this->getUser();

        $enrollment->recordAccess();
        $this->enrollmentRepository->save($enrollment);

        $completedLessonIds = $this->progressService->getCompletedLessonIds($user->getId(), $course);

        return $this->render('student/learn.html.twig', [
            'course'             => $course,
            'enrollment'         => $enrollment,
            'completedLessonIds' => $completedLessonIds,
            'currentLesson'      => null,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function findCourse(string $courseId): Course
    {
        try {
            $id = CourseId::fromString($courseId);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Identifiant invalide.');
        }

        $course = $this->courseRepository->findById($id);
        if ($course === null || !$course->isPublished()) {
            throw $this->createNotFoundException('Cours introuvable.');
        }

        return $course;
    }

    private function requireEnrollment(Course $course): ?Enrollment
    {
        /** @var User $user */
        $user       = $this->getUser();
        $enrollment = $this->enrollmentRepository->findByStudentAndCourse($user->getId(), $course->getId());

        if ($enrollment === null) {
            return null;
        }

        // Allow active AND completed (students can review finished courses)
        if ($enrollment->getStatus() === EnrollmentStatus::Cancelled
            || $enrollment->getStatus() === EnrollmentStatus::Expired) {
            return null;
        }

        return $enrollment;
    }
}
