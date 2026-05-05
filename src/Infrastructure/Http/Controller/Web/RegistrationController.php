<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Web;

use App\Application\User\Command\RegisterUser\RegisterUserCommand;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use App\Infrastructure\Http\Form\RegistrationFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface      $commandBus,
        private readonly UserRepositoryInterface  $userRepository,
        private readonly TokenStorageInterface    $tokenStorage,
    ) {}

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $form = $this->createForm(RegistrationFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{firstName:string,lastName:string,email:string,plainPassword:string} $data */
            $data = $form->getData();

            try {
                $envelope = $this->commandBus->dispatch(new RegisterUserCommand(
                    email:         $data['email'],
                    firstName:     $data['firstName'],
                    lastName:      $data['lastName'],
                    plainPassword: $data['plainPassword'],
                    role:          Role::Student,
                ));

                /** @var UserId $userId */
                $userId = $envelope->last(HandledStamp::class)?->getResult();

                if ($userId instanceof UserId) {
                    $user = $this->userRepository->findById($userId);
                    if ($user !== null) {
                        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
                        $this->tokenStorage->setToken($token);
                        $request->getSession()->set('_security_main', serialize($token));

                        $this->addFlash('success', "Bienvenue, {$user->getFirstName()} ! Votre compte a été créé.");
                        return $this->redirectToRoute('app_dashboard');
                    }
                }

                $this->addFlash('success', 'Compte créé avec succès ! Connectez-vous pour accéder à votre espace.');
                return $this->redirectToRoute('app_login');

            } catch (HandlerFailedException $e) {
                $cause   = $e->getPrevious();
                $message = $cause instanceof \DomainException
                    ? $cause->getMessage()
                    : 'Une erreur est survenue lors de la création du compte.';

                $this->addFlash('danger', $message);
            }
        }

        return $this->render('registration/register.html.twig', ['form' => $form]);
    }
}
