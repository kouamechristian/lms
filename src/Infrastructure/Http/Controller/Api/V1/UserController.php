<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Application\User\Command\RegisterUser\RegisterUserCommand;
use App\Application\User\Query\GetUser\GetUserQuery;
use App\Domain\User\ValueObject\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/users', name: 'users_')]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $commandBus,
        private readonly MessageBusInterface $queryBus,
    ) {}

    #[Route('', name: 'register', methods: ['POST'])]
    public function register(Request $request, ValidatorInterface $validator): JsonResponse
    {
        $data = $request->toArray();

        $command = new RegisterUserCommand(
            email: $data['email'] ?? '',
            firstName: $data['firstName'] ?? '',
            lastName: $data['lastName'] ?? '',
            plainPassword: $data['password'] ?? '',
            role: Role::Student,
        );

        try {
            $envelope = $this->commandBus->dispatch($command);
            $userId = $envelope->last(HandledStamp::class)?->getResult();

            return $this->json(['id' => (string) $userId], Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    #[Route('/me', name: 'me', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        $query = new GetUserQuery($user->getUserIdentifier());

        $envelope = $this->queryBus->dispatch($query);
        $dto = $envelope->last(HandledStamp::class)?->getResult();

        return $this->json($dto);
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function getUserById(string $id): JsonResponse
    {
        try {
            $envelope = $this->queryBus->dispatch(new GetUserQuery($id));
            $dto = $envelope->last(HandledStamp::class)?->getResult();

            return $this->json($dto);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
