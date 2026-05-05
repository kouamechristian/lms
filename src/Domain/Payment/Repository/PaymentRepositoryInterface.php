<?php

declare(strict_types=1);

namespace App\Domain\Payment\Repository;

use App\Domain\Payment\Entity\Payment;
use App\Domain\Payment\ValueObject\PaymentStatus;
use App\Domain\User\ValueObject\UserId;

interface PaymentRepositoryInterface
{
    public function findById(string $id): ?Payment;

    public function findByTransactionId(string $transactionId): ?Payment;

    public function findByEnrollmentId(string $enrollmentId): ?Payment;

    /** @return Payment[] */
    public function findByUser(UserId $userId, int $limit = 20, int $offset = 0): array;

    /** @return Payment[] */
    public function findByStatus(PaymentStatus $status): array;

    /** @return Payment[] */
    public function findByCourse(string $courseId): array;

    /** Total revenue from completed payments for a given period */
    public function calculateRevenue(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): float;

    /** Revenue grouped by month for a given period */
    public function calculateRevenueByMonth(int $year): array;

    public function countByStatus(PaymentStatus $status): int;

    public function countAll(): int;

    /** @return Payment[] */
    public function findAll(int $limit = 20, int $offset = 0): array;

    public function save(Payment $payment): void;
}
