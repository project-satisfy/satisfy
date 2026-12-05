<?php

declare(strict_types=1);

namespace Playbloom\Security;

use Playbloom\Security\Model\AdminUser;

interface AdminUserDeserializerInterface
{
    /**
     * @return list<AdminUser>
     */
    public function deserialize(string $json): array;
}
