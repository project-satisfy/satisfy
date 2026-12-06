<?php

declare(strict_types=1);

namespace Playbloom\Security;

use Playbloom\Security\Model\AdminUser;

interface AdminUserNormalizerInterface
{
    /**
     * @param list<AdminUser> $users
     *
     * @return array<string, array{password: string, roles: list<string>, enabled: bool}>
     */
    public function normalize(array $users): array;
}
