<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Admin;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/courses')]
#[IsGranted('ROLE_ADMIN')]
final class AdminCourseController extends AbstractController
{
    private const PAGE_SIZE = 20;

    public function __construct(
        private readonly CourseRepositoryInterface     $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
    ) {}

    #[Route('', name: 'admin_courses_list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $page   = max(1, $request->query->getInt('page', 1));
        $status = $request->query->getString('status');
        $q      = $request->query->getString('q');

        if ($q !== '') {
            $courses = $this->courseRepository->search($q, null, 100);
            $total   = count($courses);
        } elseif ($status !== '') {
            $statusEnum = CourseStatus::tryFrom($status);
            $courses    = $statusEnum ? $this->courseRepository->findByStatus($statusEnum) : [];
            $total      = count($courses);
        } else {
            $total   = $this->courseRepository->countAll();
            $courses = $this->courseRepository->findAll(self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE);
        }

        return $this->render('admin/courses/index.html.twig', [
            'courses'      => $courses,
            'total'        => $total,
            'page'         => $page,
            'pageSize'     => self::PAGE_SIZE,
            'pages'        => max(1, (int) ceil($total / self::PAGE_SIZE)),
            'statusFilter' => $status,
            'searchQuery'  => $q,
            'stats' => [
                'total'     => $this->courseRepository->countAll(),
                'published' => $this->courseRepository->countByStatus(CourseStatus::Published),
                'draft'     => $this->courseRepository->countByStatus(CourseStatus::Draft),
                'archived'  => $this->courseRepository->countByStatus(CourseStatus::Archived),
            ],
        ]);
    }

    #[Route('/{id}', name: 'admin_courses_show', methods: ['GET'])]
    public function show(string $id): Response
    {
        $course = $this->findCourse($id);

        try {
            $courseId    = CourseId::fromString($id);
            $enrollments = $this->enrollmentRepository->findByCourse($courseId);
            $enrollCount = $this->enrollmentRepository->countByCourse($courseId);
        } catch (\InvalidArgumentException) {
            $enrollments = [];
            $enrollCount = 0;
        }

        return $this->render('admin/courses/show.html.twig', [
            'course'      => $course,
            'enrollments' => $enrollments,
            'enrollCount' => $enrollCount,
        ]);
    }

    #[Route('/{id}/publish', name: 'admin_courses_publish', methods: ['POST'])]
    public function publish(string $id, Request $request): Response
    {
        $this->validateCsrf('admin_course_' . $id, $request);
        $course = $this->findCourse($id);

        try {
            $course->publish();
            $this->courseRepository->save($course);
            $this->addFlash('success', "« {$course->getTitle()} » est maintenant publié.");
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_courses_show', ['id' => $id]);
    }

    #[Route('/{id}/archive', name: 'admin_courses_archive', methods: ['POST'])]
    public function archive(string $id, Request $request): Response
    {
        $this->validateCsrf('admin_course_' . $id, $request);
        $course = $this->findCourse($id);

        try {
            $course->archive();
            $this->courseRepository->save($course);
            $this->addFlash('warning', "« {$course->getTitle()} » a été archivé.");
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_courses_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'admin_courses_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $this->validateCsrf('admin_course_delete_' . $id, $request);
        $course = $this->findCourse($id);
        $title  = $course->getTitle();

        $this->courseRepository->remove($course);
        $this->addFlash('warning', "« {$title} » a été supprimé définitivement.");

        return $this->redirectToRoute('admin_courses_list');
    }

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

    private function validateCsrf(string $tokenId, Request $request): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
