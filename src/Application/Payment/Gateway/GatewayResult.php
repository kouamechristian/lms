<?php

declare(strict_types=1);

namespace App\Application\Payment\Gateway;

final readonly class GatewayResult
{
    public function __construct(
        public bool $success,
        public ?string $transactionId = null,
        public ?string $paymentIntentId = null,
        public array $metadata = [],
        public ?string $errorMessage = null,
    ) {}

    public static function success(
        string $transactionId,
        ?string $paymentIntentId = null,
        array $metadata = [],
    ): self {
        return new self(true, $transactionId, $paymentIntentId, $metadata);
    }

    public static function failure(string $errorMessage, array $metadata = []): self
    {
        return new self(false, null, null, $metadata, $errorMessage);
    }
}
