<?php

declare(strict_types=1);

namespace App\Infrastructure\EventSubscriber;

use App\Domain\User\Event\UserRegisteredEvent;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class UserRegisteredSubscriber
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $appUrl,
    ) {}

    public function __invoke(UserRegisteredEvent $event): void
    {
        $verificationUrl = sprintf(
            '%s/verify-email?token=%s&email=%s',
            $this->appUrl,
            $event->verificationToken,
            urlencode($event->email),
        );

        $email = (new Email())
            ->from('noreply@lms.local')
            ->to($event->email)
            ->subject('Bienvenue sur LMS — Confirmez votre adresse email')
            ->html(sprintf(
                '<h1>Bonjour %s !</h1><p>Cliquez <a href="%s">ici</a> pour confirmer votre email.</p>',
                $event->fullName,
                $verificationUrl,
            ));

        $this->mailer->send($email);
    }
}
