<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Teacher;

use App\Application\Course\Command\CreateModule\CreateModuleCommand;
use App\Application\Course\Command\DeleteModule\DeleteModuleCommand;
use App\Application\Course\Command\UpdateModule\UpdateModuleCommand;
use App\Domain\Course\Entity\Course;
use App\Domain\Course\Entity\Module;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\Repository\ModuleRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\Entity\User;
use App\Infrastructure\Http\Form\Course\ModuleFormType;
use App\Infrastructure\Security\Voter\CourseVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/teacher/courses/{courseId}/modules')]
#[IsGranted('ROLE_TEACHER')]
final class ModuleController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface       $commandBus,
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly ModuleRepositoryInterface $moduleRepository,
    ) {}

    // ── Création ──────────────────────────────────────────────────────────────

    #[Route('/new', name: 'teacher_modules_new', methods: ['GET', 'POST'])]
    public function new(string $courseId, Request $request): Response
    {
        $course = $this->findCourse($courseId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        $form = $this->createForm(ModuleFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                $this->commandBus->dispatch(new CreateModuleCommand(
                    courseId:         (string) $course->getId(),
                    requestingUserId: (string) $user->getId(),
                    title:            $data['title'],
                    description:      $data['description'] ?: null,
                ));

                $this->addFlash('success', 'Module ajouté.');

                return $this->redirectToRoute('teacher_courses_show', ['id' => $courseId]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            }
        }

        return $this->render('teacher/module/new.html.twig', [
            'form'   => $form,
            'course' => $course,
        ]);
    }

    // ── Édition ───────────────────────────────────────────────────────────────

    #[Route('/{id}/edit', name: 'teacher_modules_edit', methods: ['GET', 'POST'])]
    public function edit(string $courseId, string $id, Request $request): Response
    {
        $course = $this->findCourse($courseId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        $module = $this->findModule($id);

        $form = $this->createForm(ModuleFormType::class, [
            'title'       => $module->getTitle(),
            'description' => $module->getDescription(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                $this->commandBus->dispatch(new UpdateModuleCommand(
                    moduleId:         $module->getId(),
                    requestingUserId: (string) $user->getId(),
                    title:            $data['title'],
                    description:      $data['description'] ?: null,
                ));

                $this->addFlash('success', 'Module mis à jour.');

                return $this->redirectToRoute('teacher_courses_show', ['id' => $courseId]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            }
        }

        return $this->render('teacher/module/edit.html.twig', [
            'form'   => $form,
            'course' => $course,
            'module' => $module,
        ]);
    }

    // ── Suppression ───────────────────────────────────────────────────────────

    #[Route('/{id}/delete', name: 'teacher_modules_delete', methods: ['POST'])]
    public function delete(string $courseId, string $id, Request $request): Response
    {
        $course = $this->findCourse($courseId);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        if (!$this->isCsrfTokenValid('delete_module_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->commandBus->dispatch(new DeleteModuleCommand(
                moduleId:         $id,
                requestingUserId: (string) $user->getId(),
            ));

            $this->addFlash('warning', 'Module supprimé.');
        } catch (HandlerFailedException $e) {
            $this->addFlash('danger', $this->unwrapMessage($e));
        }

        return $this->redirectToRoute('teacher_courses_show', ['id' => $courseId]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findCourse(string $id): Course
    {
        try {
            $courseId = CourseId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Identifiant invalide.');
        }

        $course = $this->courseRepository->findById($courseId);
        if ($course === null) {
            throw $this->createNotFoundException('Cours introuvable.');
        }

        return $course;
    }

    private function findModule(string $id): Module
    {
        $module = $this->moduleRepository->findById($id);
        if ($module === null) {
            throw $this->createNotFoundException('Module introuvable.');
        }

        return $module;
    }

    private function unwrapMessage(HandlerFailedException $e): string
    {
        $cause = $e->getPrevious();
        return $cause instanceof \DomainException ? $cause->getMessage() : 'Une erreur est survenue.';
    }
}
