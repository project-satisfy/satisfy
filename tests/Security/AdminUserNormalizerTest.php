<?php

namespace Playbloom\Tests\Security;

use PHPUnit\Framework\TestCase;
use Playbloom\Security\AdminUserNormalizer;
use Playbloom\Security\Model\AdminUser;

class AdminUserNormalizerTest extends TestCase
{
    public function testItUsesUsernamesAsInMemoryProviderKeys(): void
    {
        $usersData = [
            'admin' => [
                'password' => 'secret',
                'roles' => ['ROLE_ADMIN'],
            ],
            'reader' => [
                'password' => 'read',
                'roles' => ['ROLE_USER'],
                'enabled' => false,
            ],
        ];
        foreach ($usersData as $username => $userData) {
            $users[] = $this->setUpAdminUser($username, $userData['password'], $userData['roles'], $userData['enabled'] ?? true);
            if (!array_key_exists('enabled', $userData)) {
                $usersData[$username]['enabled'] = true;
            }
        }

        $normalized = (new AdminUserNormalizer())->normalize($users);

        $this->assertSame($usersData, $normalized);
    }

    public function testItRejectsDuplicateUsernames(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Duplicate username "admin"');

        (new AdminUserNormalizer())->normalize([
            $this->setUpAdminUser('admin', 'secret', ['ROLE_ADMIN']),
            $this->setUpAdminUser('admin', 'another-secret', ['ROLE_USER']),
        ]);
    }

    private function setUpAdminUser(
        string $username,
        string $password,
        array $roles,
        bool $enabled = true,
    ): AdminUser {
        return new AdminUser($username, $password, $roles, $enabled);
    }
}
