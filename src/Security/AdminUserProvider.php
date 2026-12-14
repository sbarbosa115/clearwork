<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * A single admin account defined by ADMIN_USERNAME and ADMIN_PASSWORD_HASH
 * in .env.local. Generate the hash with: php bin/console security:hash-password
 *
 * @implements UserProviderInterface<InMemoryUser>
 */
class AdminUserProvider implements UserProviderInterface
{
    public function __construct(
        #[Autowire('%env(default::ADMIN_USERNAME)%')] private ?string $username,
        #[Autowire('%env(default::ADMIN_PASSWORD_HASH)%')] private ?string $passwordHash,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        if (!$this->username || !$this->passwordHash || !hash_equals($this->username, $identifier)) {
            throw new UserNotFoundException();
        }

        return new InMemoryUser($this->username, $this->passwordHash, ['ROLE_ADMIN']);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof InMemoryUser) {
            throw new UnsupportedUserException();
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return $class === InMemoryUser::class;
    }
}
