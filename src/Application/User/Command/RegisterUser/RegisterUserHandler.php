<?php

declare(strict_types=1);

namespace App\Application\User\Command\RegisterUser;

use App\Domain\User\Entity\User;
use App\Domain\User\Event\UserRegisteredEvent;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Email;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsMessageHandler]
final class RegisterUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MessageBusInterface $eventBus,
    ) {}

    public function __invoke(RegisterUserCommand $command): UserId
    {
        $email = new Email($command->email);

        if ($this->userRepository->existsByEmail($email)) {
            throw new \DomainException("A user with email '{$email}' already exists.");
        }

        $userId = UserId::generate();
        $user = User::register(
            id: $userId,
            email: (string) $email,
            firstName: $command->firstName,
            lastName: $command->lastName,
            role: $command->role,
        );

        $hashedPassword = $this->passwordHasher->hashPassword($user, $command->plainPassword);
        $user->setPassword($hashedPassword);

        $token = bin2hex(random_bytes(32));
        $user->setEmailVerificationToken($token);

        $this->userRepository->save($user);

        $this->eventBus->dispatch(new UserRegisteredEvent(
            userId: $userId,
            email: (string) $email,
            fullName: $user->getFullName(),
            verificationToken: $token,
        ));

        return $userId;
    }
}
