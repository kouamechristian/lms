<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Student;

use App\Application\Quiz\Service\QuizService;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Enrollment\ValueObject\EnrollmentStatus;
use App\Domain\Quiz\Entity\Quiz;
use App\Domain\Quiz\Entity\QuizAttempt;
use App\Domain\Quiz\Repository\QuizAttemptRepositoryInterface;
use App\Domain\Quiz\Repository\QuizRepositoryInterface;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/learn/{courseId}/quiz')]
#[IsGranted('ROLE_USER')]
final class QuizController extends AbstractController
{
    public function __construct(
        private readonly QuizRepositoryInterface        $quizRepository,
        private readonly QuizAttemptRepositoryInterface $attemptRepository,
        private readonly EnrollmentRepositoryInterface  $enrollmentRepository,
        private readonly CourseRepositoryInterface      $courseRepository,
        private readonly QuizService                   $quizService,
    ) {}

    // ── Quiz intro ────────────────────────────────────────────────────────────

    #[Route('/{quizId}', name: 'student_quiz_intro', methods: ['GET'])]
    public function intro(string $courseId, string $quizId): Response
    {
        $quiz = $this->findQuiz($quizId);
        $this->requireEnrollment($courseId);

        /** @var User $user */
        $user = $this->getUser();

        $attempts    = $this->attemptRepository->findByStudentAndQuiz($user->getId(), $quizId);
        $bestAttempt = $this->attemptRepository->findBestAttempt($user->getId(), $quizId);
        $count       = count($attempts);
        $canAttempt  = $quiz->canAttempt($count);
        $hasPassed   = $this->attemptRepository->hasPassedQuiz($user->getId(), $quizId);

        return $this->render('student/quiz/intro.html.twig', [
            'quiz'        => $quiz,
            'courseId'    => $courseId,
            'attempts'    => $attempts,
            'bestAttempt' => $bestAttempt,
            'canAttempt'  => $canAttempt,
            'hasPassed'   => $hasPassed,
            'count'       => $count,
        ]);
    }

    // ── Start / resume attempt ────────────────────────────────────────────────

    #[Route('/{quizId}/start', name: 'student_quiz_start', methods: ['POST'])]
    public function start(string $courseId, string $quizId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('quiz_start_' . $quizId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $quiz = $this->findQuiz($quizId);

        /** @var User $user */
        $user = $this->getUser();

        try {
            $attempt = $this->quizService->startAttempt($user, $quiz, $courseId);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('student_quiz_intro', [
                'courseId' => $courseId,
                'quizId'   => $quizId,
            ]);
        }

        return $this->redirectToRoute('student_quiz_take', [
            'courseId'  => $courseId,
            'quizId'    => $quizId,
            'attemptId' => $attempt->getId(),
        ]);
    }

    // ── Take quiz ─────────────────────────────────────────────────────────────

    #[Route('/{quizId}/attempt/{attemptId}', name: 'student_quiz_take', methods: ['GET'])]
    public function take(string $courseId, string $quizId, string $attemptId): Response
    {
        $quiz    = $this->findQuiz($quizId);
        $attempt = $this->findAttempt($attemptId);
        $this->requireAttemptOwnership($attempt);
        $this->requireEnrollment($courseId);

        if ($attempt->isCompleted()) {
            return $this->redirectToRoute('student_quiz_result', [
                'courseId'  => $courseId,
                'quizId'    => $quizId,
                'attemptId' => $attemptId,
            ]);
        }

        if ($attempt->isExpired()) {
            $this->addFlash('warning', 'Le temps imparti est écoulé — votre tentative a expiré.');
            return $this->redirectToRoute('student_quiz_intro', [
                'courseId' => $courseId,
                'quizId'   => $quizId,
            ]);
        }

        $questions = $quiz->getQuestions()->toArray();
        if ($quiz->isShuffleQuestions()) {
            shuffle($questions);
        }

        return $this->render('student/quiz/take.html.twig', [
            'quiz'      => $quiz,
            'attempt'   => $attempt,
            'questions' => $questions,
            'courseId'  => $courseId,
        ]);
    }

    // ── Submit answers ────────────────────────────────────────────────────────

    #[Route('/{quizId}/attempt/{attemptId}/submit', name: 'student_quiz_submit', methods: ['POST'])]
    public function submit(string $courseId, string $quizId, string $attemptId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('quiz_submit_' . $attemptId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $attempt = $this->findAttempt($attemptId);
        $this->requireAttemptOwnership($attempt);

        if ($attempt->isCompleted()) {
            return $this->redirectToRoute('student_quiz_result', [
                'courseId'  => $courseId,
                'quizId'    => $quizId,
                'attemptId' => $attemptId,
            ]);
        }

        // Extract answers from POST: field name pattern: answers[questionId][] or answers[questionId]
        $rawAnswers = $request->request->all('answers');

        try {
            $this->quizService->submitAttempt($attempt, $rawAnswers);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('student_quiz_take', [
                'courseId'  => $courseId,
                'quizId'    => $quizId,
                'attemptId' => $attemptId,
            ]);
        }

        return $this->redirectToRoute('student_quiz_result', [
            'courseId'  => $courseId,
            'quizId'    => $quizId,
            'attemptId' => $attemptId,
        ]);
    }

    // ── Results + correction ──────────────────────────────────────────────────

    #[Route('/{quizId}/attempt/{attemptId}/result', name: 'student_quiz_result', methods: ['GET'])]
    public function result(string $courseId, string $quizId, string $attemptId): Response
    {
        $quiz    = $this->findQuiz($quizId);
        $attempt = $this->findAttempt($attemptId);
        $this->requireAttemptOwnership($attempt);

        if (!$attempt->isCompleted()) {
            return $this->redirectToRoute('student_quiz_take', [
                'courseId'  => $courseId,
                'quizId'    => $quizId,
                'attemptId' => $attemptId,
            ]);
        }

        $correction = $this->quizService->buildCorrection($attempt);

        return $this->render('student/quiz/result.html.twig', [
            'quiz'       => $quiz,
            'attempt'    => $attempt,
            'correction' => $correction,
            'courseId'   => $courseId,
            'lessonId'   => $quiz->getLesson()->getId(),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findQuiz(string $id): Quiz
    {
        $quiz = $this->quizRepository->findById($id);
        if ($quiz === null) {
            throw $this->createNotFoundException('Quiz introuvable.');
        }
        return $quiz;
    }

    private function findAttempt(string $id): QuizAttempt
    {
        $attempt = $this->attemptRepository->findById($id);
        if ($attempt === null) {
            throw $this->createNotFoundException('Tentative introuvable.');
        }
        return $attempt;
    }

    private function requireAttemptOwnership(QuizAttempt $attempt): void
    {
        /** @var User $user */
        $user = $this->getUser();
        if ((string) $attempt->getStudentId() !== (string) $user->getId()) {
            throw $this->createAccessDeniedException();
        }
    }

    private function requireEnrollment(string $courseId): void
    {
        try {
            $id = CourseId::fromString($courseId);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }

        /** @var User $user */
        $user       = $this->getUser();
        $enrollment = $this->enrollmentRepository->findByStudentAndCourse($user->getId(), $id);

        $canAccess = $enrollment !== null
            && $enrollment->getStatus() !== EnrollmentStatus::Cancelled
            && $enrollment->getStatus() !== EnrollmentStatus::Expired;

        if (!$canAccess) {
            $this->addFlash('warning', 'Vous devez être inscrit au cours pour passer ce quiz.');
            throw $this->createAccessDeniedException();
        }
    }
}
