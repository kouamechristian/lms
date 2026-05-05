<?php

declare(strict_types=1);

namespace App\Application\User\Query\GetUser;

use App\Application\User\DTO\UserDTO;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GetUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function __invoke(GetUserQuery $query): UserDTO
    {
        $user = $this->userRepository->findById(UserId::fromString($query->userId));

        if ($user === null) {
            throw UserNotFoundException::withId(UserId::fromString($query->userId));
        }

        return UserDTO::fromEntity($user);
    }
}
