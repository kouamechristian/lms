<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Student;

use App\Application\Progress\Service\ProgressService;
use App\Domain\Course\Entity\Course;
use App\Domain\Course\Entity\Lesson;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\Repository\LessonRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Enrollment\ValueObject\EnrollmentStatus;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/learn/{courseId}/lesson')]
#[IsGranted('ROLE_USER')]
final class LessonController extends AbstractController
{
    public function __construct(
        private readonly CourseRepositoryInterface     $courseRepository,
        private readonly LessonRepositoryInterface     $lessonRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly ProgressService              $progressService,
    ) {}

    // ── Show lesson ───────────────────────────────────────────────────────────

    #[Route('/{lessonId}', name: 'student_lesson_show', methods: ['GET'])]
    public function show(string $courseId, string $lessonId): Response
    {
        $course     = $this->findCourse($courseId);
        $enrollment = $this->requireEnrollment($course, $courseId);
        $lesson     = $this->findLesson($lessonId, $course);

        /** @var User $user */
        $user = $this->getUser();

        $completedLessonIds = $this->progressService->getCompletedLessonIds($user->getId(), $course);
        $isCompleted        = in_array($lessonId, $completedLessonIds, true);
        [$prev, $next]      = $this->buildNavigation($course, $lesson);

        return $this->render('student/lesson.html.twig', [
            'course'             => $course,
            'enrollment'         => $enrollment,
            'lesson'             => $lesson,
            'isCompleted'        => $isCompleted,
            'prevLesson'         => $prev,
            'nextLesson'         => $next,
            'completedLessonIds' => $completedLessonIds,
            'currentLesson'      => $lesson,
        ]);
    }

    // ── Mark lesson as complete ───────────────────────────────────────────────

    #[Route('/{lessonId}/complete', name: 'student_lesson_complete', methods: ['POST'])]
    public function complete(string $courseId, string $lessonId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('lesson_complete_' . $lessonId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $course = $this->findCourse($courseId);
        $this->requireEnrollment($course, $courseId);
        $lesson = $this->findLesson($lessonId, $course);

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->progressService->completeLesson($user->getId(), $lesson, $course);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('student_lesson_show', [
                'courseId' => $courseId,
                'lessonId' => $lessonId,
            ]);
        }

        // Auto-advance to next published lesson
        [, $next] = $this->buildNavigation($course, $lesson);

        if ($next !== null) {
            return $this->redirectToRoute('student_lesson_show', [
                'courseId' => $courseId,
                'lessonId' => $next->getId(),
            ]);
        }

        $this->addFlash('success', 'Bravo ! Vous avez terminé toutes les leçons de ce cours.');
        return $this->redirectToRoute('student_learn', ['courseId' => $courseId]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findCourse(string $courseId): Course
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

    private function requireEnrollment(Course $course, string $courseId): Enrollment
    {
        /** @var User $user */
        $user       = $this->getUser();
        $enrollment = $this->enrollmentRepository->findByStudentAndCourse($user->getId(), $course->getId());

        $canAccess = $enrollment !== null
            && $enrollment->getStatus() !== EnrollmentStatus::Cancelled
            && $enrollment->getStatus() !== EnrollmentStatus::Expired;

        if (!$canAccess) {
            $this->addFlash('warning', 'Vous devez être inscrit pour accéder à ce cours.');
            // Store redirect target in query parameter for post-login redirect
            throw $this->createAccessDeniedException();
        }

        return $enrollment;
    }

    private function findLesson(string $lessonId, Course $course): Lesson
    {
        $lesson = $this->lessonRepository->findById($lessonId);

        if ($lesson === null || !$lesson->isPublished()) {
            throw $this->createNotFoundException('Leçon introuvable.');
        }

        // Security: lesson must belong to this course
        if ((string) $lesson->getModule()->getCourse()->getId() !== (string) $course->getId()) {
            throw $this->createNotFoundException('Leçon introuvable.');
        }

        return $lesson;
    }

    /**
     * Build an ordered flat list of all published lessons and find prev/next relative to $current.
     *
     * @return array{0: Lesson|null, 1: Lesson|null}
     */
    private function buildNavigation(Course $course, Lesson $current): array
    {
        $flat = [];
        foreach ($course->getModules() as $module) {
            foreach ($module->getLessons() as $lesson) {
                if ($lesson->isPublished()) {
                    $flat[] = $lesson;
                }
            }
        }

        $ids   = array_map(fn(Lesson $l) => $l->getId(), $flat);
        $index = array_search($current->getId(), $ids, true);

        if ($index === false) {
            return [null, null];
        }

        return [
            $flat[$index - 1] ?? null,
            $flat[$index + 1] ?? null,
        ];
    }
}
