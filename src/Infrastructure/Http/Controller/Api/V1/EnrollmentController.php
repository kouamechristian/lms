<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Application\Enrollment\Command\EnrollStudent\EnrollStudentCommand;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/enrollments', name: 'enrollments_')]
#[IsGranted('ROLE_STUDENT')]
final class EnrollmentController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $commandBus,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
    ) {}

    #[Route('', name: 'enroll', methods: ['POST'])]
    public function enroll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $data = $request->toArray();

        $command = new EnrollStudentCommand(
            studentId: (string) $user->getId(),
            courseId: $data['courseId'] ?? '',
        );

        try {
            $envelope = $this->commandBus->dispatch($command);
            $enrollmentId = $envelope->last(HandledStamp::class)?->getResult();

            return $this->json(['id' => $enrollmentId], Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/my', name: 'my_enrollments', methods: ['GET'])]
    public function myEnrollments(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $enrollments = $this->enrollmentRepository->findByStudent($user->getId());

        return $this->json(array_map(fn($e) => [
            'id' => $e->getId(),
            'courseId' => (string) $e->getCourseId(),
            'status' => $e->getStatus()->value,
            'progressPercent' => $e->getProgressPercent(),
            'enrolledAt' => $e->getEnrolledAt()->format(\DateTimeInterface::ATOM),
            'completedAt' => $e->getCompletedAt()?->format(\DateTimeInterface::ATOM),
        ], $enrollments));
    }

    #[Route('/course/{courseId}', name: 'course_students', methods: ['GET'])]
    #[IsGranted('ROLE_INSTRUCTOR')]
    public function courseStudents(string $courseId): JsonResponse
    {
        $enrollments = $this->enrollmentRepository->findByCourse(CourseId::fromString($courseId));

        return $this->json([
            'total' => count($enrollments),
            'enrollments' => array_map(fn($e) => [
                'studentId' => (string) $e->getStudentId(),
                'status' => $e->getStatus()->value,
                'progressPercent' => $e->getProgressPercent(),
                'enrolledAt' => $e->getEnrolledAt()->format(\DateTimeInterface::ATOM),
            ], $enrollments),
        ]);
    }
}
