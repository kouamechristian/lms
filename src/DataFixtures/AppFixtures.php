<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        foreach ($this->users() as $data) {
            $user = User::register(
                id: UserId::generate(),
                email: $data['email'],
                firstName: $data['firstName'],
                lastName: $data['lastName'],
                role: $data['role'],
            );

            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $data['password'])
            );

            if ($data['role'] === Role::Admin) {
                // Auto-verify admin account
                $user->setEmailVerificationToken('verified');
                $user->verifyEmail('verified');
            }

            $manager->persist($user);
            $this->addReference('user_' . $data['ref'], $user);
        }

        $manager->flush();
    }

    /** @return array<array{ref: string, email: string, firstName: string, lastName: string, password: string, role: Role}> */
    private function users(): array
    {
        return [
            [
                'ref'       => 'admin',
                'email'     => 'admin@lms.dev',
                'firstName' => 'Alice',
                'lastName'  => 'Admin',
                'password'  => 'Admin1234!',
                'role'      => Role::Admin,
            ],
            [
                'ref'       => 'teacher1',
                'email'     => 'teacher@lms.dev',
                'firstName' => 'Bob',
                'lastName'  => 'Formateur',
                'password'  => 'Teacher1234!',
                'role'      => Role::Teacher,
            ],
            [
                'ref'       => 'student1',
                'email'     => 'student@lms.dev',
                'firstName' => 'Claire',
                'lastName'  => 'Étudiante',
                'password'  => 'Student1234!',
                'role'      => Role::Student,
            ],
        ];
    }
}
