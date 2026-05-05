<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoursePublicController extends AbstractController
{
    public function __construct(
        private readonly CourseRepositoryInterface    $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
    ) {}

    #[Route('/catalog', name: 'course_catalog', methods: ['GET'])]
    public function catalog(): Response
    {
        $courses = $this->courseRepository->findPublished(100);
        return $this->render('course/catalog.html.twig', ['courses' => $courses]);
    }

    #[Route('/courses/{slug}', name: 'course_show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        $course = $this->courseRepository->findBySlug($slug);
        if ($course === null || !$course->isPublished()) {
            throw $this->createNotFoundException('Cours introuvable.');
        }

        $isEnrolled = false;
        $user = $this->getUser();
        if ($user instanceof User) {
            $isEnrolled = $this->enrollmentRepository->isStudentEnrolled(
                $user->getId(),
                $course->getId(),
            );
        }

        return $this->render('course/show.html.twig', [
            'course'     => $course,
            'isEnrolled' => $isEnrolled,
        ]);
    }
}
