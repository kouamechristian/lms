<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Teacher;

use App\Application\Course\Command\CreateCourse\CreateCourseCommand;
use App\Application\Course\Command\DeleteCourse\DeleteCourseCommand;
use App\Application\Course\Command\PublishCourse\PublishCourseCommand;
use App\Application\Course\Command\UpdateCourse\UpdateCourseCommand;
use App\Domain\Course\Entity\Category;
use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\Entity\User;
use App\Infrastructure\Http\Form\Course\CourseFormType;
use App\Infrastructure\Security\Voter\CourseVoter;
use App\Infrastructure\Service\FileUploadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/teacher/courses')]
#[IsGranted('ROLE_TEACHER')]
final class CourseController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface     $commandBus,
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly FileUploadService       $uploadService,
    ) {}

    // ── Liste des cours du formateur ──────────────────────────────────────────

    #[Route('', name: 'teacher_courses_index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var User $user */
        $user    = $this->getUser();
        $courses = $this->courseRepository->findByInstructor($user->getId());

        return $this->render('teacher/course/index.html.twig', ['courses' => $courses]);
    }

    // ── Création ──────────────────────────────────────────────────────────────

    #[Route('/new', name: 'teacher_courses_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $form = $this->createForm(CourseFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                $thumbnailUrl = $this->handleThumbnailUpload($form);

                $envelope = $this->commandBus->dispatch(new CreateCourseCommand(
                    instructorId:     (string) $user->getId(),
                    title:            $data['title'],
                    description:      $data['description'],
                    level:            $data['level'],
                    shortDescription: $data['shortDescription'] ?: null,
                    category:         $data['category'] instanceof Category ? $data['category']->getId() : null,
                    price:            (float) ($data['price'] ?? 0),
                    tags:             $this->parseTags($data['tags'] ?? ''),
                    thumbnailUrl:     $thumbnailUrl,
                    language:         $data['language'] ?? 'fr',
                    requirements:     $this->parseLines($data['requirements'] ?? ''),
                    objectives:       $this->parseLines($data['objectives'] ?? ''),
                ));
                $courseId = $envelope->last(HandledStamp::class)?->getResult();

                $this->addFlash('success', 'Cours créé avec succès !');

                return $this->redirectToRoute('teacher_courses_show', ['id' => (string) $courseId]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('teacher/course/new.html.twig', ['form' => $form]);
    }

    // ── Détail avec modules ───────────────────────────────────────────────────

    #[Route('/{id}', name: 'teacher_courses_show', methods: ['GET'])]
    public function show(string $id): Response
    {
        $course = $this->findCourse($id);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        return $this->render('teacher/course/show.html.twig', ['course' => $course]);
    }

    // ── Édition ───────────────────────────────────────────────────────────────

    #[Route('/{id}/edit', name: 'teacher_courses_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request): Response
    {
        $course = $this->findCourse($id);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        $form = $this->createForm(CourseFormType::class, [
            'title'            => $course->getTitle(),
            'shortDescription' => $course->getShortDescription(),
            'description'      => $course->getDescription(),
            'level'            => $course->getLevel(),
            'language'         => $course->getLanguage(),
            'price'            => $course->getPrice(),
            'category'         => $course->getCategory(),
            'requirements'     => implode("\n", $course->getRequirements()),
            'objectives'       => implode("\n", $course->getObjectives()),
            'tags'             => implode(', ', $course->getTags()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $data = $form->getData();

            try {
                $thumbnailUrl = $this->handleThumbnailUpload($form) ?? $course->getThumbnailUrl();

                $this->commandBus->dispatch(new UpdateCourseCommand(
                    courseId:         (string) $course->getId(),
                    requestingUserId: (string) $user->getId(),
                    title:            $data['title'],
                    description:      $data['description'],
                    level:            $data['level'],
                    price:            (float) ($data['price'] ?? 0),
                    shortDescription: $data['shortDescription'] ?: null,
                    categoryId:       $data['category'] instanceof Category ? $data['category']->getId() : null,
                    thumbnailUrl:     $thumbnailUrl,
                    language:         $data['language'] ?? 'fr',
                    requirements:     $this->parseLines($data['requirements'] ?? ''),
                    objectives:       $this->parseLines($data['objectives'] ?? ''),
                    tags:             $this->parseTags($data['tags'] ?? ''),
                ));

                $this->addFlash('success', 'Cours mis à jour.');

                return $this->redirectToRoute('teacher_courses_show', ['id' => $id]);
            } catch (HandlerFailedException $e) {
                $this->addFlash('danger', $this->unwrapMessage($e));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('teacher/course/edit.html.twig', [
            'form'   => $form,
            'course' => $course,
        ]);
    }

    // ── Suppression ───────────────────────────────────────────────────────────

    #[Route('/{id}/delete', name: 'teacher_courses_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $course = $this->findCourse($id);
        $this->denyAccessUnlessGranted(CourseVoter::DELETE, $course);

        if (!$this->isCsrfTokenValid('delete_course_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->commandBus->dispatch(new DeleteCourseCommand(
                courseId:         (string) $course->getId(),
                requestingUserId: (string) $user->getId(),
            ));

            $this->addFlash('warning', 'Cours supprimé.');
        } catch (HandlerFailedException $e) {
            $this->addFlash('danger', $this->unwrapMessage($e));
        }

        return $this->redirectToRoute('teacher_courses_index');
    }

    // ── Publication ───────────────────────────────────────────────────────────

    #[Route('/{id}/publish', name: 'teacher_courses_publish', methods: ['POST'])]
    public function publish(string $id, Request $request): Response
    {
        $course = $this->findCourse($id);
        $this->denyAccessUnlessGranted(CourseVoter::PUBLISH, $course);

        if (!$this->isCsrfTokenValid('publish_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->commandBus->dispatch(new PublishCourseCommand(
                courseId:         (string) $course->getId(),
                requestingUserId: (string) $user->getId(),
            ));

            $this->addFlash('success', 'Cours publié !');
        } catch (HandlerFailedException $e) {
            $this->addFlash('danger', $this->unwrapMessage($e));
        }

        return $this->redirectToRoute('teacher_courses_show', ['id' => $id]);
    }

    // ── Archive ───────────────────────────────────────────────────────────────

    #[Route('/{id}/archive', name: 'teacher_courses_archive', methods: ['POST'])]
    public function archive(string $id, Request $request): Response
    {
        $course = $this->findCourse($id);
        $this->denyAccessUnlessGranted(CourseVoter::EDIT, $course);

        if (!$this->isCsrfTokenValid('archive_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $course->archive();
            $this->courseRepository->save($course);
            $this->addFlash('warning', 'Cours archivé.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('teacher_courses_show', ['id' => $id]);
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

    private function handleThumbnailUpload(\Symfony\Component\Form\FormInterface $form): ?string
    {
        $file = $form->get('thumbnailFile')->getData();
        if ($file === null) {
            return null;
        }

        return $this->uploadService->uploadCourseThumbnail($file);
    }

    /** @return string[] */
    private function parseLines(string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $text))));
    }

    /** @return string[] */
    private function parseTags(string $text): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $text))));
    }

    private function unwrapMessage(HandlerFailedException $e): string
    {
        $cause = $e->getPrevious();
        return $cause instanceof \DomainException || $cause instanceof \InvalidArgumentException
            ? $cause->getMessage()
            : 'Une erreur est survenue.';
    }
}
