<?php

declare(strict_types=1);

namespace App\Infrastructure\EventSubscriber;

use App\Domain\Course\Event\CoursePublishedEvent;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class CoursePublishedSubscriber
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly MailerInterface $mailer,
    ) {}

    public function __invoke(CoursePublishedEvent $event): void
    {
        $instructor = $this->userRepository->findById($event->instructorId);
        if ($instructor === null) {
            return;
        }

        $email = (new Email())
            ->from('noreply@lms.local')
            ->to($instructor->getEmail())
            ->subject("Votre cours est publié : {$event->courseTitle}")
            ->html(sprintf(
                '<p>Bonjour %s, votre cours <strong>%s</strong> est maintenant visible par tous les étudiants.</p>',
                $instructor->getFullName(),
                $event->courseTitle,
            ));

        $this->mailer->send($email);
    }
}
