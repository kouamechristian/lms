<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Domain\Quiz\Entity\QuizAttempt;
use App\Domain\Quiz\Repository\QuizAttemptRepositoryInterface;
use App\Domain\Quiz\Repository\QuizRepositoryInterface;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/quizzes', name: 'quizzes_')]
final class QuizController extends AbstractController
{
    public function __construct(
        private readonly QuizRepositoryInterface $quizRepository,
        private readonly QuizAttemptRepositoryInterface $attemptRepository,
    ) {}

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function show(string $id): JsonResponse
    {
        $quiz = $this->quizRepository->findById($id);
        if ($quiz === null) {
            return $this->json(['error' => 'Quiz not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'id'               => $quiz->getId(),
            'title'            => $quiz->getTitle(),
            'description'      => $quiz->getDescription(),
            'passingScore'     => $quiz->getPassingScore(),
            'timeLimitMinutes' => $quiz->getTimeLimitMinutes(),
            'allowRetakes'     => $quiz->isAllowRetakes(),
            'maxAttempts'      => $quiz->getMaxAttempts(),
            'totalQuestions'   => $quiz->getQuestions()->count(),
            'totalPoints'      => $quiz->getTotalPoints(),
        ]);
    }

    #[Route('/{id}/attempt', name: 'start_attempt', methods: ['POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function startAttempt(string $id): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $quiz = $this->quizRepository->findById($id);
        if ($quiz === null) {
            return $this->json(['error' => 'Quiz not found.'], Response::HTTP_NOT_FOUND);
        }

        $existingAttempts = $this->attemptRepository->countByStudentAndQuiz($user->getId(), $id);

        if (!$quiz->canAttempt($existingAttempts)) {
            return $this->json([
                'error' => "Maximum attempts reached ({$quiz->getMaxAttempts()}).",
            ], Response::HTTP_FORBIDDEN);
        }

        $attempt = new QuizAttempt($quiz, $user->getId());
        $this->attemptRepository->save($attempt);

        $questions = $quiz->getQuestions()->toArray();
        if ($quiz->isShuffleQuestions()) {
            shuffle($questions);
        }

        return $this->json([
            'attemptId' => $attempt->getId(),
            'startedAt' => $attempt->getStartedAt()->format(\DateTimeInterface::ATOM),
            'questions' => array_map(function ($q) use ($quiz) {
                $answers = $q->getAnswers()->toArray();
                if ($quiz->isShuffleAnswers()) {
                    shuffle($answers);
                }
                return [
                    'id'       => $q->getId(),
                    'text'     => $q->getText(),
                    'type'     => $q->getType()->value,
                    'imageUrl' => $q->getImageUrl(),
                    'points'   => $q->getPoints(),
                    'answers'  => array_map(fn($a) => [
                        'id'   => $a->getId(),
                        'text' => $a->getText(),
                    ], $answers),
                ];
            }, $questions),
        ], Response::HTTP_CREATED);
    }

    #[Route('/attempts/{attemptId}/submit', name: 'submit_attempt', methods: ['POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function submitAttempt(string $attemptId, Request $request): JsonResponse
    {
        /** @var User $user */
        $user    = $this->getUser();
        $attempt = $this->attemptRepository->findById($attemptId);

        if ($attempt === null) {
            return $this->json(['error' => 'Attempt not found.'], Response::HTTP_NOT_FOUND);
        }

        if (!$attempt->getStudentId()->equals($user->getId())) {
            return $this->json(['error' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        if ($attempt->isExpired()) {
            return $this->json(['error' => 'Time limit exceeded.'], Response::HTTP_GONE);
        }

        try {
            $answers = $request->toArray()['answers'] ?? [];
            $attempt->submit($answers);
            $this->attemptRepository->save($attempt);

            $quiz = $attempt->getQuiz();
            $response = [
                'score'        => $attempt->getScore(),
                'isPassed'     => $attempt->isPassed(),
                'passingScore' => $quiz->getPassingScore(),
                'timeTaken'    => $attempt->getTimeTakenSeconds(),
                'completedAt'  => $attempt->getCompletedAt()?->format(\DateTimeInterface::ATOM),
            ];

            if ($quiz->isShowCorrectAnswers()) {
                $response['correctAnswers'] = [];
                foreach ($quiz->getQuestions() as $q) {
                    $response['correctAnswers'][$q->getId()] = $q->getCorrectAnswers()
                        ->map(fn($a) => [
                            'id'          => $a->getId(),
                            'text'        => $a->getText(),
                            'explanation' => $a->getExplanation(),
                        ])->toArray();
                }
            }

            return $this->json($response);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    #[Route('/attempts/{attemptId}', name: 'attempt_result', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function attemptResult(string $attemptId): JsonResponse
    {
        /** @var User $user */
        $user    = $this->getUser();
        $attempt = $this->attemptRepository->findById($attemptId);

        if ($attempt === null || !$attempt->getStudentId()->equals($user->getId())) {
            return $this->json(['error' => 'Not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'id'          => $attempt->getId(),
            'score'       => $attempt->getScore(),
            'isPassed'    => $attempt->isPassed(),
            'startedAt'   => $attempt->getStartedAt()->format(\DateTimeInterface::ATOM),
            'completedAt' => $attempt->getCompletedAt()?->format(\DateTimeInterface::ATOM),
            'timeTaken'   => $attempt->getTimeTakenSeconds(),
        ]);
    }
}
