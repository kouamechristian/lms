<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Application\Progress\Command\UpdateProgress\UpdateProgressCommand;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Progress\Repository\LessonProgressRepositoryInterface;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/progress', name: 'progress_')]
#[IsGranted('ROLE_STUDENT')]
final class ProgressController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $commandBus,
        private readonly LessonProgressRepositoryInterface $progressRepository,
    ) {}

    #[Route('/lesson', name: 'update_lesson', methods: ['POST'])]
    public function updateLesson(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $data = $request->toArray();

        $command = new UpdateProgressCommand(
            studentId: (string) $user->getId(),
            lessonId: $data['lessonId'] ?? '',
            courseId: $data['courseId'] ?? '',
            watchedSeconds: (int) ($data['watchedSeconds'] ?? 0),
            markCompleted: (bool) ($data['markCompleted'] ?? false),
        );

        try {
            $this->commandBus->dispatch($command);
            return $this->json(['message' => 'Progress updated.']);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/course/{courseId}', name: 'course_progress', methods: ['GET'])]
    public function courseProgress(string $courseId): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $progressList = $this->progressRepository->findByStudentAndCourse(
            $user->getId(),
            CourseId::fromString($courseId),
        );

        return $this->json(array_map(fn($p) => [
            'lessonId' => $p->getLessonId(),
            'isCompleted' => $p->isCompleted(),
            'watchedSeconds' => $p->getWatchedSeconds(),
            'completedAt' => $p->getCompletedAt()?->format(\DateTimeInterface::ATOM),
        ], $progressList));
    }
}
