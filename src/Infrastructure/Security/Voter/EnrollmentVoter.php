<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Enrollment>
 */
final class EnrollmentVoter extends Voter
{
    public const VIEW = 'ENROLLMENT_VIEW';
    public const CANCEL = 'ENROLLMENT_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true)
            && $subject instanceof Enrollment;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        /** @var Enrollment $enrollment */
        $enrollment = $subject;

        return $enrollment->getStudentId()->equals($user->getId());
    }
}
