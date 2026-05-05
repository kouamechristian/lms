<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\User;

use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    private function createUser(Role $role = Role::Student): User
    {
        return User::register(
            id: UserId::generate(),
            email: 'test@example.com',
            firstName: 'Jean',
            lastName: 'Dupont',
            role: $role,
        );
    }

    public function testRegisterCreatesUserWithCorrectData(): void
    {
        $user = $this->createUser();

        $this->assertSame('test@example.com', $user->getEmail());
        $this->assertSame('Jean', $user->getFirstName());
        $this->assertSame('Dupont', $user->getLastName());
        $this->assertSame('Jean Dupont', $user->getFullName());
        $this->assertTrue($user->isActive());
        $this->assertFalse($user->isEmailVerified());
        $this->assertContains('ROLE_STUDENT', $user->getRoles());
    }

    public function testUserStartsWithStudentRole(): void
    {
        $user = $this->createUser(Role::Student);
        $this->assertTrue($user->hasRole(Role::Student));
        $this->assertFalse($user->hasRole(Role::Instructor));
    }

    public function testPromoteToInstructor(): void
    {
        $user = $this->createUser();
        $user->promoteToInstructor();

        $this->assertTrue($user->hasRole(Role::Instructor));
        $this->assertTrue($user->hasRole(Role::Student));
    }

    public function testDeactivateUser(): void
    {
        $user = $this->createUser();
        $user->deactivate();

        $this->assertFalse($user->isActive());

        $user->activate();
        $this->assertTrue($user->isActive());
    }

    public function testEmailVerification(): void
    {
        $user = $this->createUser();
        $token = 'valid_token';
        $user->setEmailVerificationToken($token);
        $user->verifyEmail($token);

        $this->assertTrue($user->isEmailVerified());
    }

    public function testEmailVerificationFailsWithWrongToken(): void
    {
        $user = $this->createUser();
        $user->setEmailVerificationToken('correct_token');

        $this->expectException(\DomainException::class);
        $user->verifyEmail('wrong_token');
    }

    public function testUpdateProfile(): void
    {
        $user = $this->createUser();
        $user->updateProfile('Marie', 'Martin');

        $this->assertSame('Marie', $user->getFirstName());
        $this->assertSame('Martin', $user->getLastName());
        $this->assertNotNull($user->getUpdatedAt());
    }
}
