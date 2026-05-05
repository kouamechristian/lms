<?php

declare(strict_types=1);

namespace App\Application\Payment\Service;

final readonly class PurchaseResult
{
    public function __construct(
        public bool $success,
        public ?string $enrollmentId = null,
        public ?string $paymentId = null,
        public ?string $errorMessage = null,
    ) {}

    public static function success(string $enrollmentId, string $paymentId): self
    {
        return new self(true, $enrollmentId, $paymentId);
    }

    public static function failure(string $errorMessage): self
    {
        return new self(false, null, null, $errorMessage);
    }
}
