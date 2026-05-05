<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use App\Domain\User\ValueObject\UserId;

final class UserNotFoundException extends \DomainException
{
    public static function withId(UserId $id): self
    {
        return new self("User not found with ID: {$id}");
    }

    public static function withEmail(string $email): self
    {
        return new self("User not found with email: {$email}");
    }
}
