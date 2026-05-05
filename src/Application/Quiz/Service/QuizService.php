<?php

declare(strict_types=1);

namespace App\Application\Quiz\Service;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Quiz\Entity\Quiz;
use App\Domain\Quiz\Entity\QuizAttempt;
use App\Domain\Quiz\Repository\QuizAttemptRepositoryInterface;
use App\Domain\User\Entity\User;

final class QuizService
{
    public function __construct(
        private readonly QuizAttemptRepositoryInterface $attemptRepository,
        private readonly EnrollmentRepositoryInterface  $enrollmentRepository,
    ) {}

    /**
     * Start a new attempt or resume an in-progress one.
     *
     * @throws \DomainException when not enrolled, or max attempts reached
     */
    public function startAttempt(User $student, Quiz $quiz, string $courseId): QuizAttempt
    {
        $enrolled = $this->enrollmentRepository->isStudentEnrolled(
            $student->getId(),
            CourseId::fromString($courseId),
        );
        if (!$enrolled) {
            throw new \DomainException('Vous devez être inscrit au cours pour passer ce quiz.');
        }

        // Resume an in-progress attempt if it exists and hasn't expired
        $last = $this->attemptRepository->findLastAttempt($student->getId(), $quiz->getId());
        if ($last !== null && !$last->isCompleted() && !$last->isExpired()) {
            return $last;
        }

        $existingCount = $this->attemptRepository->countByStudentAndQuiz($student->getId(), $quiz->getId());
        if (!$quiz->canAttempt($existingCount)) {
            throw new \DomainException('Vous avez atteint le nombre maximum de tentatives pour ce quiz.');
        }

        $attempt = new QuizAttempt($quiz, $student->getId());
        $this->attemptRepository->save($attempt);

        return $attempt;
    }

    /**
     * Grade and persist the student's submission.
     *
     * $answers format: ['questionId' => ['answerId', ...], ...]
     * For open-text questions the value is a plain string.
     *
     * @param array<string, string|string[]> $rawAnswers
     * @throws \DomainException when the attempt is already submitted
     */
    public function submitAttempt(QuizAttempt $attempt, array $rawAnswers): void
    {
        // Normalize: each question maps to an array of IDs (or a string for open-text)
        $normalized = [];
        foreach ($rawAnswers as $questionId => $value) {
            $normalized[$questionId] = is_array($value) ? array_values($value) : [$value];
        }

        $attempt->submit($normalized);
        $this->attemptRepository->save($attempt);
    }

    /**
     * Build the correction map for a completed attempt.
     *
     * Returns per-question data: correct answer IDs, student answer IDs, is_correct flag.
     *
     * @return array<string, array{correct: string[], student: string[], is_correct: bool, explanation: ?string}>
     */
    public function buildCorrection(QuizAttempt $attempt): array
    {
        $result    = [];
        $submitted = $attempt->getAnswers();

        foreach ($attempt->getQuiz()->getQuestions() as $question) {
            $correctIds = $question->getCorrectAnswers()
                ->map(fn($a) => $a->getId())
                ->toArray();

            $studentIds = $submitted[$question->getId()] ?? [];

            $result[$question->getId()] = [
                'correct'     => $correctIds,
                'student'     => $studentIds,
                'is_correct'  => $question->getType()->hasAutomaticCorrection()
                    && $question->validateStudentAnswer($studentIds),
                'explanation' => $question->getExplanation(),
            ];
        }

        return $result;
    }
}
