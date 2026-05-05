<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Controls access to User resources (profiles, admin actions).
 *
 * @extends Voter<string, User>
 */
final class UserVoter extends Voter
{
    public const PROFILE_VIEW     = 'PROFILE_VIEW';
    public const PROFILE_EDIT     = 'PROFILE_EDIT';
    public const USER_PROMOTE     = 'USER_PROMOTE';
    public const USER_DEACTIVATE  = 'USER_DEACTIVATE';

    private const ATTRIBUTES = [
        self::PROFILE_VIEW,
        self::PROFILE_EDIT,
        self::USER_PROMOTE,
        self::USER_DEACTIVATE,
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::ATTRIBUTES, true)
            && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $currentUser = $token->getUser();
        if (!$currentUser instanceof User) {
            return false;
        }

        /** @var User $targetUser */
        $targetUser = $subject;

        // Admin can do everything
        if ($currentUser->hasRole(Role::Admin)) {
            return true;
        }

        $isSelf = $currentUser->getId()->equals($targetUser->getId());

        return match ($attribute) {
            self::PROFILE_VIEW    => $isSelf,
            self::PROFILE_EDIT    => $isSelf && $currentUser->isActive(),
            // Admin-only actions — already handled above
            self::USER_PROMOTE,
            self::USER_DEACTIVATE => false,
            default               => false,
        };
    }
}
