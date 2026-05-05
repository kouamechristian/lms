<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        $courses = $this->courseRepository->findPublished(8);
        return $this->render('home.html.twig', ['courses' => $courses]);
    }

    #[Route('/dashboard', name: 'app_dashboard')]
    #[Route('/student/dashboard', name: 'student_dashboard')]
    #[Route('/teacher/dashboard', name: 'teacher_dashboard')]
    #[IsGranted('ROLE_USER')]
    public function dashboard(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->hasRole(Role::Admin)) {
            return $this->redirectToRoute('admin_dashboard');
        }

        if ($user->hasRole(Role::Teacher)) {
            return $this->instructorDashboard($user);
        }

        return $this->studentDashboard($user);
    }

    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }
        
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();
        
        return $this->render('security/login.html.twig', [
            'error' => $error,
            'last_username' => $lastUsername,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Handled by security firewall.');
    }

    private function adminDashboard(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => count($this->userRepository->findAll()),
            'publishedCourses' => $this->courseRepository->countByStatus(CourseStatus::Published),
            'draftCourses' => $this->courseRepository->countByStatus(CourseStatus::Draft),
        ]);
    }

    private function instructorDashboard(User $user): Response
    {
        $courses = $this->courseRepository->findByInstructor($user->getId());
        return $this->render('instructor/dashboard.html.twig', [
            'courses' => $courses,
        ]);
    }

    private function studentDashboard(User $user): Response
    {
        $enrollments = $this->enrollmentRepository->findByStudent($user->getId());
        return $this->render('student/dashboard.html.twig', [
            'enrollments' => $enrollments,
        ]);
    }
}
