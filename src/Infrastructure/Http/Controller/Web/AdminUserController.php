<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web;

use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Email;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use App\Infrastructure\Http\Form\Admin\AdminUserFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    public function __construct(
        private readonly UserRepositoryInterface       $userRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly PaymentRepositoryInterface    $paymentRepository,
        private readonly UserPasswordHasherInterface   $passwordHasher,
    ) {}

    // ── List ─────────────────────────────────────────────────────────────────

    #[Route('', name: 'admin_users_list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $query = $request->query->getString('q');

        $users = $query !== ''
            ? $this->userRepository->search($query)
            : $this->userRepository->findAll();

        return $this->render('admin/users/index.html.twig', [
            'users'       => $users,
            'searchQuery' => $query,
            'stats'       => [
                'total'    => $this->userRepository->countAll(),
                'active'   => $this->userRepository->countActive(),
                'teachers' => $this->userRepository->countByRole(Role::Teacher),
                'students' => $this->userRepository->countByRole(Role::Student),
            ],
        ]);
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    #[Route('/{id}', name: 'admin_users_show', methods: ['GET'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function show(string $id): Response
    {
        $user        = $this->findUserOrNotFound($id);
        $userId      = $user->getId();
        $enrollments = $this->enrollmentRepository->findByStudent($userId);
        $payments    = $this->paymentRepository->findByUser($userId, 20);

        return $this->render('admin/users/show.html.twig', [
            'user'        => $user,
            'enrollments' => $enrollments,
            'payments'    => $payments,
        ]);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    #[Route('/new', name: 'admin_users_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(AdminUserFormType::class, [
            'isActive' => true,
            'roles'    => [Role::Student->value],
        ], ['is_create' => true]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data  = $form->getData();
            $email = new Email(strtolower(trim($data['email'])));

            if ($this->userRepository->existsByEmail($email)) {
                $this->addFlash('danger', 'Cette adresse e-mail est déjà utilisée.');
                return $this->render('admin/users/create.html.twig', ['form' => $form]);
            }

            $user = User::register(
                id: UserId::generate(),
                email: (string) $email,
                firstName: $data['firstName'],
                lastName:  $data['lastName'],
                role: Role::Student,
            );

            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $form->get('plainPassword')->getData())
            );

            $user->syncRoles($data['roles'] ?? [Role::Student->value]);

            if (!($data['isActive'] ?? true)) {
                $user->deactivate();
            }

            $this->userRepository->save($user);
            $this->addFlash('success', "L'utilisateur {$user->getFullName()} a été créé.");

            return $this->redirectToRoute('admin_users_show', ['id' => $user->getId()]);
        }

        return $this->render('admin/users/create.html.twig', ['form' => $form]);
    }

    // ── Edit ──────────────────────────────────────────────────────────────────

    #[Route('/{id}/edit', name: 'admin_users_edit', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function edit(string $id, Request $request): Response
    {
        $user = $this->findUserOrNotFound($id);

        $currentRoles = array_filter(
            $user->getRoles(),
            fn($r) => $r !== 'ROLE_USER'
        );

        $form = $this->createForm(AdminUserFormType::class, [
            'firstName' => $user->getFirstName(),
            'lastName'  => $user->getLastName(),
            'email'     => $user->getEmail(),
            'roles'     => array_values($currentRoles),
            'isActive'  => $user->isActive(),
        ], ['is_create' => false]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data     = $form->getData();
            $newEmail = strtolower(trim($data['email']));

            // Email uniqueness check (excluding the current user)
            if ($newEmail !== $user->getEmail()) {
                $emailVo = new Email($newEmail);
                if ($this->userRepository->existsByEmail($emailVo)) {
                    $this->addFlash('danger', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
                    return $this->render('admin/users/edit.html.twig', ['form' => $form, 'user' => $user]);
                }
                $user->changeEmail($newEmail);
            }

            // Profile fields
            $user->updateProfile(
                firstName: $data['firstName'],
                lastName:  $data['lastName'],
            );

            // Password (optional on edit)
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword !== null && $plainPassword !== '') {
                $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            }

            // Roles — prevent admin from removing their own admin role
            /** @var User $currentAdmin */
            $currentAdmin = $this->getUser();
            $newRoles     = $data['roles'] ?? [];

            if ($user->getId()->equals($currentAdmin->getId())
                && !in_array(Role::Admin->value, $newRoles, true)) {
                $this->addFlash('danger', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
                return $this->render('admin/users/edit.html.twig', ['form' => $form, 'user' => $user]);
            }

            $user->syncRoles($newRoles ?: [Role::Student->value]);

            // Active status
            if ($data['isActive'] ?? false) {
                $user->activate();
            } elseif (!$user->getId()->equals($currentAdmin->getId())) {
                $user->deactivate();
            }

            $this->userRepository->save($user);
            $this->addFlash('success', "L'utilisateur {$user->getFullName()} a été mis à jour.");

            return $this->redirectToRoute('admin_users_show', ['id' => $user->getId()]);
        }

        return $this->render('admin/users/edit.html.twig', ['form' => $form, 'user' => $user]);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    #[Route('/{id}/delete', name: 'admin_users_delete', methods: ['POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function delete(string $id, Request $request): Response
    {
        $this->validateCsrf('admin_user_delete_' . $id, $request);

        /** @var User $currentAdmin */
        $currentAdmin = $this->getUser();
        $user = $this->findUserOrNotFound($id);

        if ($user->getId()->equals($currentAdmin->getId())) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('admin_users_list');
        }

        if ($user->isAdmin()) {
            $this->addFlash('danger', 'Impossible de supprimer un compte administrateur.');
            return $this->redirectToRoute('admin_users_list');
        }

        $name = $user->getFullName();
        $this->userRepository->remove($user);
        $this->addFlash('success', "L'utilisateur {$name} a été supprimé.");

        return $this->redirectToRoute('admin_users_list');
    }

    // ── Quick role actions ────────────────────────────────────────────────────

    #[Route('/{id}/promote', name: 'admin_users_promote', methods: ['POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function promote(string $id, Request $request): Response
    {
        $this->validateCsrf('promote_' . $id, $request);

        $user = $this->findUserOrNotFound($id);
        $user->promoteToTeacher();
        $this->userRepository->save($user);

        $this->addFlash('success', "{$user->getFullName()} est maintenant formateur.");
        return $this->redirectToRoute('admin_users_list');
    }

    #[Route('/{id}/revoke-teacher', name: 'admin_users_revoke_teacher', methods: ['POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function revokeTeacher(string $id, Request $request): Response
    {
        $this->validateCsrf('revoke_' . $id, $request);

        $user = $this->findUserOrNotFound($id);
        $user->revokeRole(Role::Teacher);
        $this->userRepository->save($user);

        $this->addFlash('warning', "Le rôle formateur de {$user->getFullName()} a été révoqué.");
        return $this->redirectToRoute('admin_users_list');
    }

    #[Route('/{id}/deactivate', name: 'admin_users_deactivate', methods: ['POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function deactivate(string $id, Request $request): Response
    {
        $this->validateCsrf('deactivate_' . $id, $request);

        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $user = $this->findUserOrNotFound($id);

        if ($user->getId()->equals($currentUser->getId())) {
            $this->addFlash('danger', 'Vous ne pouvez pas désactiver votre propre compte.');
            return $this->redirectToRoute('admin_users_list');
        }

        $user->deactivate();
        $this->userRepository->save($user);

        $this->addFlash('warning', "{$user->getFullName()} a été désactivé.");
        return $this->redirectToRoute('admin_users_list');
    }

    #[Route('/{id}/activate', name: 'admin_users_activate', methods: ['POST'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function activate(string $id, Request $request): Response
    {
        $this->validateCsrf('activate_' . $id, $request);

        $user = $this->findUserOrNotFound($id);
        $user->activate();
        $this->userRepository->save($user);

        $this->addFlash('success', "{$user->getFullName()} a été réactivé.");
        return $this->redirectToRoute('admin_users_list');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findUserOrNotFound(string $id): User
    {
        try {
            $userId = UserId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Identifiant invalide.');
        }

        return $this->userRepository->findById($userId)
            ?? throw $this->createNotFoundException('Utilisateur introuvable.');
    }

    private function validateCsrf(string $tokenId, Request $request): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
