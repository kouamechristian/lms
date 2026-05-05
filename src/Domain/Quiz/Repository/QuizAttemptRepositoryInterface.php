<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Repository;

use App\Domain\Quiz\Entity\QuizAttempt;
use App\Domain\User\ValueObject\UserId;

interface QuizAttemptRepositoryInterface
{
    public function findById(string $id): ?QuizAttempt;

    /** @return QuizAttempt[] All attempts for a student on a given quiz */
    public function findByStudentAndQuiz(UserId $studentId, string $quizId): array;

    /** Best (highest score) completed attempt */
    public function findBestAttempt(UserId $studentId, string $quizId): ?QuizAttempt;

    /** Last attempt, completed or in progress */
    public function findLastAttempt(UserId $studentId, string $quizId): ?QuizAttempt;

    public function countByStudentAndQuiz(UserId $studentId, string $quizId): int;

    public function hasPassedQuiz(UserId $studentId, string $quizId): bool;

    /** @return QuizAttempt[] */
    public function findByQuiz(string $quizId): array;

    public function save(QuizAttempt $attempt): void;
}
