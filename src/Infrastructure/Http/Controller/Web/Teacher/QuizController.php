<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Teacher;

use App\Domain\Course\Entity\Lesson;
use App\Domain\Course\Repository\LessonRepositoryInterface;
use App\Domain\Quiz\Entity\Quiz;
use App\Domain\Quiz\Repository\QuizAttemptRepositoryInterface;
use App\Domain\Quiz\Repository\QuizRepositoryInterface;
use App\Domain\Quiz\ValueObject\QuestionType;
use App\Domain\User\Entity\User;
use App\Infrastructure\Http\Form\Quiz\AddQuestionFormType;
use App\Infrastructure\Http\Form\Quiz\QuizSettingsFormType;
use App\Infrastructure\Security\Voter\CourseVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/teacher/quiz')]
#[IsGranted('ROLE_TEACHER')]
final class QuizController extends AbstractController
{
    public function __construct(
        private readonly QuizRepositoryInterface        $quizRepository,
        private readonly QuizAttemptRepositoryInterface $attemptRepository,
        private readonly LessonRepositoryInterface      $lessonRepository,
    ) {}

    // ── Create quiz for a lesson ───────────────────────────────────────────────

    #[Route('/lesson/{lessonId}/new', name: 'teacher_quiz_new', methods: ['GET', 'POST'])]
    public function new(string $lessonId, Request $request): Response
    {
        $lesson = $this->findLesson($lessonId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $lesson->getModule()->getCourse());

        // If quiz already exists, redirect to it
        $existing = $this->quizRepository->findByLessonId($lessonId);
        if ($existing !== null) {
            return $this->redirectToRoute('teacher_quiz_show', ['quizId' => $existing->getId()]);
        }

        $form = $this->createForm(QuizSettingsFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $quiz = new Quiz($lesson, $data['title'], $data['passingScore'] ?? 70);
            $quiz->update(
                title:              $data['title'],
                description:        $data['description'],
                passingScore:       $data['passingScore'] ?? 70,
                timeLimitMinutes:   $data['timeLimitMinutes'] > 0 ? $data['timeLimitMinutes'] : null,
                allowRetakes:       (bool) ($data['allowRetakes'] ?? true),
                maxAttempts:        $data['maxAttempts'] ?? 0,
                shuffleQuestions:   (bool) ($data['shuffleQuestions'] ?? false),
                shuffleAnswers:     (bool) ($data['shuffleAnswers'] ?? false),
                showCorrectAnswers: (bool) ($data['showCorrectAnswers'] ?? true),
            );

            $this->quizRepository->save($quiz);
            $this->addFlash('success', 'Quiz créé. Ajoutez maintenant vos questions.');

            return $this->redirectToRoute('teacher_quiz_show', ['quizId' => $quiz->getId()]);
        }

        return $this->render('teacher/quiz/new.html.twig', [
            'form'   => $form,
            'lesson' => $lesson,
        ]);
    }

    // ── Show quiz + questions ──────────────────────────────────────────────────

    #[Route('/{quizId}', name: 'teacher_quiz_show', methods: ['GET', 'POST'])]
    public function show(string $quizId, Request $request): Response
    {
        $quiz   = $this->findQuiz($quizId);
        $lesson = $quiz->getLesson();
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $lesson->getModule()->getCourse());

        $questionForm = $this->createForm(AddQuestionFormType::class);
        $questionForm->handleRequest($request);

        if ($questionForm->isSubmitted() && $questionForm->isValid()) {
            $data = $questionForm->getData();
            $type = $data['type'] instanceof QuestionType ? $data['type'] : QuestionType::from($data['type']);

            $question = $quiz->addQuestion($data['text'], $type, $data['points'] ?? 1);

            if ($data['explanation']) {
                $question->update(
                    text:        $data['text'],
                    type:        $type,
                    explanation: $data['explanation'],
                    points:      $data['points'] ?? 1,
                    position:    $question->getPosition(),
                );
            }

            // Collect non-empty answers from the 6 slots
            $hasAnswer = false;
            for ($i = 1; $i <= 6; $i++) {
                $text    = trim((string) ($data["answer{$i}Text"] ?? ''));
                $correct = (bool) ($data["answer{$i}Correct"] ?? false);

                if ($text !== '') {
                    $question->addAnswer($text, $correct);
                    $hasAnswer = true;
                }
            }

            if (!$hasAnswer) {
                $this->addFlash('warning', 'La question a été ajoutée sans réponse — pensez à en ajouter.');
            }

            $this->quizRepository->save($quiz);
            $this->addFlash('success', 'Question ajoutée.');

            return $this->redirectToRoute('teacher_quiz_show', ['quizId' => $quizId]);
        }

        $attempts = $this->attemptRepository->findByQuiz($quizId);

        return $this->render('teacher/quiz/show.html.twig', [
            'quiz'         => $quiz,
            'lesson'       => $lesson,
            'questionForm' => $questionForm,
            'attempts'     => $attempts,
        ]);
    }

    // ── Edit quiz settings ─────────────────────────────────────────────────────

    #[Route('/{quizId}/edit', name: 'teacher_quiz_edit', methods: ['GET', 'POST'])]
    public function edit(string $quizId, Request $request): Response
    {
        $quiz   = $this->findQuiz($quizId);
        $lesson = $quiz->getLesson();
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $lesson->getModule()->getCourse());

        $form = $this->createForm(QuizSettingsFormType::class, [
            'title'              => $quiz->getTitle(),
            'description'        => $quiz->getDescription(),
            'passingScore'       => $quiz->getPassingScore(),
            'timeLimitMinutes'   => $quiz->getTimeLimitMinutes() ?? 0,
            'allowRetakes'       => $quiz->isAllowRetakes(),
            'maxAttempts'        => $quiz->getMaxAttempts(),
            'shuffleQuestions'   => $quiz->isShuffleQuestions(),
            'shuffleAnswers'     => $quiz->isShuffleAnswers(),
            'showCorrectAnswers' => $quiz->isShowCorrectAnswers(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $quiz->update(
                title:              $data['title'],
                description:        $data['description'],
                passingScore:       $data['passingScore'] ?? 70,
                timeLimitMinutes:   ($data['timeLimitMinutes'] ?? 0) > 0 ? $data['timeLimitMinutes'] : null,
                allowRetakes:       (bool) ($data['allowRetakes'] ?? true),
                maxAttempts:        $data['maxAttempts'] ?? 0,
                shuffleQuestions:   (bool) ($data['shuffleQuestions'] ?? false),
                shuffleAnswers:     (bool) ($data['shuffleAnswers'] ?? false),
                showCorrectAnswers: (bool) ($data['showCorrectAnswers'] ?? true),
            );

            $this->quizRepository->save($quiz);
            $this->addFlash('success', 'Paramètres du quiz mis à jour.');

            return $this->redirectToRoute('teacher_quiz_show', ['quizId' => $quizId]);
        }

        return $this->render('teacher/quiz/edit.html.twig', [
            'form'  => $form,
            'quiz'  => $quiz,
        ]);
    }

    // ── Delete question ────────────────────────────────────────────────────────

    #[Route('/{quizId}/questions/{questionId}/delete', name: 'teacher_quiz_question_delete', methods: ['POST'])]
    public function deleteQuestion(string $quizId, string $questionId, Request $request): Response
    {
        $quiz = $this->findQuiz($quizId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $quiz->getLesson()->getModule()->getCourse());

        if (!$this->isCsrfTokenValid('del_question_' . $questionId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        foreach ($quiz->getQuestions() as $question) {
            if ($question->getId() === $questionId) {
                // Doctrine orphanRemoval will delete it when quiz is saved
                $quiz->getQuestions()->removeElement($question);
                $quiz->reorderQuestions();
                $this->quizRepository->save($quiz);
                $this->addFlash('warning', 'Question supprimée.');
                break;
            }
        }

        return $this->redirectToRoute('teacher_quiz_show', ['quizId' => $quizId]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findLesson(string $id): Lesson
    {
        $lesson = $this->lessonRepository->findById($id);
        if ($lesson === null) {
            throw $this->createNotFoundException('Leçon introuvable.');
        }
        return $lesson;
    }

    private function findQuiz(string $id): Quiz
    {
        $quiz = $this->quizRepository->findById($id);
        if ($quiz === null) {
            throw $this->createNotFoundException('Quiz introuvable.');
        }
        return $quiz;
    }
}
