<?php

declare(strict_types=1);

namespace App\Application\User\Command\RegisterUser;

use App\Domain\User\ValueObject\Role;

final readonly class RegisterUserCommand
{
    public function __construct(
        public string $email,
        public string $firstName,
        public string $lastName,
        public string $plainPassword,
        public Role $role = Role::Student,
    ) {}
}
