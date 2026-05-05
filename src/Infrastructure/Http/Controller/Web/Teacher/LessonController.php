<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Teacher;

use App\Application\Course\Command\CreateLesson\CreateLessonCommand;
use App\Application\Course\Command\DeleteLesson\DeleteLessonCommand;
use App\Application\Course\Command\UpdateLesson\UpdateLessonCommand;
use App\Domain\Course\Entity\Lesson;
use App\Domain\Course\Entity\Module;
use App\Domain\Course\Repository\LessonRepositoryInterface;
use App\Domain\Course\Repository\ModuleRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Infrastructure\Http\Form\Course\LessonFormType;
use App\Infrastructure\Security\Voter\CourseVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/teacher/modules/{moduleId}/lessons')]
#[IsGranted('ROLE_TEACHER')]
final class LessonController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface       $commandBus,
        private readonly ModuleRepositoryInterface $moduleRepository,
        private readonly LessonRepositoryInterface $lessonRepository,
        private readonly \App\Infrastructure\Service\FileUploadService $uploadService,
    ) {}

    // ── Création ──────────────────────────────────────────────────────────────

    #[Route('/new', name: 'teacher_lessons_new', methods: ['GET', 'POST'])]
    public function new(string $moduleId, Request $request): Response
    {
        $module = $this->findModule($moduleId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $module->getCourse());

        $form = $this->createForm(LessonFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                [$attachmentUrl, $attachmentName] = $this->handleAttachmentUpload($form);

                $this->commandBus->dispatch(new CreateLessonCommand(
                    moduleId:         $module->getId(),
                    requestingUserId: (string) $user->getId(),
                    title:            $data['title'],
                    type:             $data['type'],
                    content:          $data['content'] ?: null,
                    videoUrl:         $data['videoUrl'] ?: null,
                    videoProvider:    $data['videoProvider'] ?: null,
                    durationMinutes:  (int) ($data['durationMinutes'] ?? 0),
                    isFree:           (bool) ($data['isFree'] ?? false),
                    attachmentUrl:    $attachmentUrl,
                    attachmentName:   $attachmentName,
                ));

                $this->addFlash('success', 'Leçon créée.');

                return $this->redirectToRoute('teacher_courses_show', ['id' => (string) $module->getCourse()->getId()]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('teacher/lesson/new.html.twig', [
            'form'   => $form,
            'module' => $module,
            'course' => $module->getCourse(),
        ]);
    }

    // ── Édition ───────────────────────────────────────────────────────────────

    #[Route('/{id}/edit', name: 'teacher_lessons_edit', methods: ['GET', 'POST'])]
    public function edit(string $moduleId, string $id, Request $request): Response
    {
        $module = $this->findModule($moduleId);
        $lesson = $this->findLesson($id);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $module->getCourse());

        $form = $this->createForm(LessonFormType::class, [
            'title'           => $lesson->getTitle(),
            'type'            => $lesson->getType(),
            'content'         => $lesson->getContent(),
            'videoUrl'        => $lesson->getVideoUrl(),
            'videoProvider'   => $lesson->getVideoProvider(),
            'durationMinutes' => $lesson->getDurationMinutes(),
            'isFree'          => $lesson->isFree(),
            'isPublished'     => $lesson->isPublished(),
        ], ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                [$attachmentUrl, $attachmentName] = $this->handleAttachmentUpload($form);

                $this->commandBus->dispatch(new UpdateLessonCommand(
                    lessonId:         $lesson->getId(),
                    requestingUserId: (string) $user->getId(),
                    title:            $data['title'],
                    content:          $data['content'] ?: null,
                    videoUrl:         $data['videoUrl'] ?: null,
                    videoProvider:    $data['videoProvider'] ?: null,
                    durationMinutes:  (int) ($data['durationMinutes'] ?? 0),
                    isFree:           (bool) ($data['isFree'] ?? false),
                    isPublished:      (bool) ($data['isPublished'] ?? false),
                    attachmentUrl:    $attachmentUrl,
                    attachmentName:   $attachmentName,
                ));

                $this->addFlash('success', 'Leçon mise à jour.');

                return $this->redirectToRoute('teacher_courses_show', ['id' => (string) $module->getCourse()->getId()]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('teacher/lesson/edit.html.twig', [
            'form'   => $form,
            'lesson' => $lesson,
            'module' => $module,
            'course' => $module->getCourse(),
        ]);
    }

    // ── Suppression ───────────────────────────────────────────────────────────

    #[Route('/{id}/delete', name: 'teacher_lessons_delete', methods: ['POST'])]
    public function delete(string $moduleId, string $id, Request $request): Response
    {
        $module = $this->findModule($moduleId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $module->getCourse());

        if (!$this->isCsrfTokenValid('delete_lesson_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->commandBus->dispatch(new DeleteLessonCommand(
                lessonId:         $id,
                requestingUserId: (string) $user->getId(),
            ));

            $this->addFlash('warning', 'Leçon supprimée.');
        } catch (HandlerFailedException $e) {
            $this->addFlash('danger', $this->unwrapMessage($e));
        }

        return $this->redirectToRoute('teacher_courses_show', ['id' => (string) $module->getCourse()->getId()]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findModule(string $id): Module
    {
        $module = $this->moduleRepository->findById($id);
        if ($module === null) {
            throw $this->createNotFoundException('Module introuvable.');
        }

        return $module;
    }

    private function findLesson(string $id): Lesson
    {
        $lesson = $this->lessonRepository->findById($id);
        if ($lesson === null) {
            throw $this->createNotFoundException('Leçon introuvable.');
        }

        return $lesson;
    }

    /** @return array{0: ?string, 1: ?string} [url, name] */
    private function handleAttachmentUpload(\Symfony\Component\Form\FormInterface $form): array
    {
        $file = $form->get('attachmentFile')->getData();
        if ($file === null) {
            return [null, null];
        }

        $url  = $this->uploadService->uploadLessonAttachment($file);
        $name = $file->getClientOriginalName();

        return [$url, $name];
    }

    private function unwrapMessage(HandlerFailedException $e): string
    {
        $cause = $e->getPrevious();
        return $cause instanceof \DomainException ? $cause->getMessage() : 'Une erreur est survenue.';
    }
}
