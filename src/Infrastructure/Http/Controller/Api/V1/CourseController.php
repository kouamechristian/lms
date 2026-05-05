<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Application\Course\Command\CreateCourse\CreateCourseCommand;
use App\Application\Course\Command\PublishCourse\PublishCourseCommand;
use App\Application\Course\DTO\CourseDTO;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseLevel;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/courses', name: 'courses_')]
final class CourseController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $commandBus,
        private readonly CourseRepositoryInterface $courseRepository,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $limit = min((int) $request->query->get('limit', 20), 100);
        $offset = (int) $request->query->get('offset', 0);
        $search = $request->query->get('search');
        $category = $request->query->get('category');

        $courses = $search
            ? $this->courseRepository->search($search, $category, $limit)
            : $this->courseRepository->findPublished($limit, $offset);

        return $this->json(array_map(CourseDTO::fromEntity(...), $courses));
    }

    #[Route('/{slug}', name: 'show', methods: ['GET'])]
    public function show(string $slug): JsonResponse
    {
        $course = $this->courseRepository->findBySlug($slug);
        if ($course === null) {
            return $this->json(['error' => 'Course not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(CourseDTO::fromEntity($course));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_INSTRUCTOR')]
    public function create(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $data = $request->toArray();

        $command = new CreateCourseCommand(
            instructorId: (string) $user->getId(),
            title: $data['title'] ?? '',
            description: $data['description'] ?? '',
            level: CourseLevel::from($data['level'] ?? CourseLevel::Beginner->value),
            shortDescription: $data['shortDescription'] ?? null,
            category: $data['category'] ?? null,
            price: (float) ($data['price'] ?? 0),
            tags: $data['tags'] ?? [],
        );

        try {
            $envelope = $this->commandBus->dispatch($command);
            $courseId = $envelope->last(HandledStamp::class)?->getResult();

            return $this->json(['id' => (string) $courseId], Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/publish', name: 'publish', methods: ['POST'])]
    #[IsGranted('ROLE_INSTRUCTOR')]
    public function publish(string $id): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->commandBus->dispatch(new PublishCourseCommand(
                courseId: $id,
                requestingUserId: (string) $user->getId(),
            ));

            return $this->json(['message' => 'Course published successfully.']);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/instructor/my-courses', name: 'instructor_courses', methods: ['GET'])]
    #[IsGranted('ROLE_INSTRUCTOR')]
    public function myCourses(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $courses = $this->courseRepository->findByInstructor($user->getId());

        return $this->json(array_map(CourseDTO::fromEntity(...), $courses));
    }
}
