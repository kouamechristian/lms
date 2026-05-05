<?php

declare(strict_types=1);

namespace App\Domain\User\Event;

use App\Domain\User\ValueObject\UserId;

final readonly class UserRegisteredEvent
{
    public function __construct(
        public UserId $userId,
        public string $email,
        public string $fullName,
        public string $verificationToken,
        public \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
}
