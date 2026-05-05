<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web\Admin;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\Payment\ValueObject\PaymentStatus;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Role;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminDashboardController extends AbstractController
{
    public function __construct(
        private readonly UserRepositoryInterface       $userRepository,
        private readonly CourseRepositoryInterface     $courseRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly PaymentRepositoryInterface    $paymentRepository,
    ) {}

    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $year = (int) date('Y');

        $revenueByMonth = $this->paymentRepository->calculateRevenueByMonth($year);

        // Chart.js needs labels + data arrays (months 1-12)
        $monthLabels   = ['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
        $revenueData   = [];
        $enrollData    = [];
        for ($m = 1; $m <= 12; $m++) {
            $revenueData[] = round($revenueByMonth[$m]['revenue'], 2);
            $enrollData[]  = $revenueByMonth[$m]['count'];
        }

        $recentPayments = $this->paymentRepository->findAll(8, 0);

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'users'        => $this->userRepository->countAll(),
                'active_users' => $this->userRepository->countActive(),
                'teachers'     => $this->userRepository->countByRole(Role::Teacher),
                'courses'      => $this->courseRepository->countAll(),
                'published'    => $this->courseRepository->countByStatus(CourseStatus::Published),
                'draft'        => $this->courseRepository->countByStatus(CourseStatus::Draft),
                'enrollments'  => $this->enrollmentRepository->countAll(),
                'revenue'      => $this->paymentRepository->calculateRevenue(),
                'paid'         => $this->paymentRepository->countByStatus(PaymentStatus::Completed),
                'pending'      => $this->paymentRepository->countByStatus(PaymentStatus::Pending),
            ],
            'monthLabels'    => $monthLabels,
            'revenueData'    => $revenueData,
            'enrollData'     => $enrollData,
            'recentPayments' => $recentPayments,
            'currentYear'    => $year,
        ]);
    }
}
