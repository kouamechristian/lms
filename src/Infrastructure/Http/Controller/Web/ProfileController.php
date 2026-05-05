<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web;

use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Email;
use App\Infrastructure\Http\Form\ProfileFormType;
use App\Infrastructure\Security\Voter\UserVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/profile')]
#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly SluggerInterface        $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/avatars')]
        private readonly string $avatarsDirectory,
    ) {}

    #[Route('', name: 'app_profile', methods: ['GET'])]
    public function show(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $this->denyAccessUnlessGranted(UserVoter::PROFILE_VIEW, $user);

        return $this->render('profile/show.html.twig', ['user' => $user]);
    }

    #[Route('/edit', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $this->denyAccessUnlessGranted(UserVoter::PROFILE_EDIT, $user);

        $form = $this->createForm(ProfileFormType::class, [
            'firstName' => $user->getFirstName(),
            'lastName'  => $user->getLastName(),
            'email'     => $user->getEmail(),
            'bio'       => $user->getBio(),
            'phone'     => $user->getPhone(),
            'locale'    => $user->getLocale(),
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{firstName:string,lastName:string,email:string,bio:?string,phone:?string,locale:string} $data */
            $data = $form->getData();

            // ── Email change ──────────────────────────────────────────────────
            $newEmail = strtolower(trim($data['email']));
            if ($newEmail !== $user->getEmail()) {
                $emailVo = new Email($newEmail);
                if ($this->userRepository->existsByEmail($emailVo)) {
                    $this->addFlash('danger', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
                    return $this->render('profile/edit.html.twig', ['form' => $form, 'user' => $user]);
                }
                $user->changeEmail($newEmail);
            }

            // ── Avatar upload ─────────────────────────────────────────────────
            $avatarFile = $form->get('avatarFile')->getData();
            if ($avatarFile !== null) {
                $safeFilename = $this->slugger->slug($user->getFirstName() . '-' . $user->getId());
                $newFilename  = $safeFilename . '-' . uniqid() . '.' . $avatarFile->guessExtension();

                try {
                    if (!is_dir($this->avatarsDirectory)) {
                        mkdir($this->avatarsDirectory, 0755, true);
                    }

                    // Remove old avatar file if it was uploaded locally
                    $oldUrl = $user->getAvatarUrl();
                    if ($oldUrl !== null && str_starts_with($oldUrl, '/uploads/avatars/')) {
                        $oldPath = $this->avatarsDirectory . '/' . basename($oldUrl);
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    $avatarFile->move($this->avatarsDirectory, $newFilename);
                    $user->setAvatarUrl('/uploads/avatars/' . $newFilename);
                } catch (FileException) {
                    $this->addFlash('danger', 'Erreur lors de l\'upload de l\'image. Veuillez réessayer.');
                    return $this->render('profile/edit.html.twig', ['form' => $form, 'user' => $user]);
                }
            }

            // ── Update profile fields ─────────────────────────────────────────
            $user->updateProfile(
                firstName: $data['firstName'],
                lastName:  $data['lastName'],
                bio:       $data['bio'] ?: null,
                phone:     $data['phone'] ?: null,
                locale:    $data['locale'],
            );

            $this->userRepository->save($user);
            $this->addFlash('success', 'Profil mis à jour avec succès.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/edit.html.twig', ['form' => $form, 'user' => $user]);
    }
}
