<?php

namespace Playbloom\Security;

use Playbloom\Security\Model\AdminUser;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(AdminUserNormalizerInterface::class)]
final class AdminUserNormalizer implements AdminUserNormalizerInterface
{
    /**
     * @param list<AdminUser> $users
     *
     * @return array<string, array{password: string, roles: list<string>, enabled: bool}>
     */
    public function normalize(array $users): array
    {
        $normalized = [];

        foreach ($users as $user) {
            $username = $user->username;
            if (array_key_exists($username, $normalized)) {
                throw new \InvalidArgumentException(sprintf('Duplicate username "%s"', $username));
            }
            $normalized[$username] = [
                'password' => $user->password,
                'roles' => $user->roles,
                'enabled' => $user->enabled,
            ];
        }

        return $normalized;
    }
}
