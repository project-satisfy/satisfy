<?php

namespace Playbloom\Tests\Security;

use PHPUnit\Framework\TestCase;
use Playbloom\Security\AdminUserDeserializerInterface;
use Playbloom\Security\AdminUserNormalizerInterface;
use Playbloom\Security\AdminUserParser;
use Playbloom\Security\Model\AdminUser;

class AdminUserParserTest extends TestCase
{
    public function testItDeserializesThenNormalizesUsers(): void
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
        $jsonUsers = [];
        $adminUsers = [];
        foreach ($usersData as $username => $userData) {
            $jsonUsers[] = ['username' => $username] + $userData;
            $adminUsers[] = $this->setUpAdminUser($username, $userData['password'], $userData['roles'], $userData['enabled'] ?? true);
            $usersData[$username]['enabled'] = $userData['enabled'] ?? true;
        }
        $contentEncoded = json_encode($jsonUsers, JSON_THROW_ON_ERROR);

        $normalizer = $this->createMock(AdminUserNormalizerInterface::class);
        $normalizer
            ->expects($this->once())
            ->method('normalize')
            ->with($adminUsers)
            ->willReturn($usersData);

        $deserializer = $this->createMock(AdminUserDeserializerInterface::class);
        $deserializer
            ->expects($this->once())
            ->method('deserialize')
            ->with($contentEncoded)
            ->willReturn($adminUsers);

        $parser = new AdminUserParser($deserializer, $normalizer);

        $users = $parser->parse($contentEncoded);

        $this->assertSame($usersData, $users);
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
