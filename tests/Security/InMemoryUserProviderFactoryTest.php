<?php

namespace Playbloom\Tests\Security;

use org\bovigo\vfs\vfsStreamFile;
use PHPUnit\Framework\TestCase;
use Playbloom\Security\AdminUserParserInterface;
use Playbloom\Security\InMemoryUserProviderFactory;
use Playbloom\Tests\Traits\VfsTrait;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

class InMemoryUserProviderFactoryTest extends TestCase
{
    use VfsTrait;

    protected function setUp(): void
    {
        $this->vfsSetup();
    }

    protected function tearDown(): void
    {
        $this->vfsTearDown();
    }

    public function testDisabledAuthDoesNotReadFileOrDelegate(): void
    {
        $parser = $this->createMock(AdminUserParserInterface::class);
        $parser->expects($this->never())->method('parse');

        $provider = (new InMemoryUserProviderFactory($parser))->create(false, $this->vfsRoot->url() . '/missing.json');

        $this->expectException(UserNotFoundException::class);
        $provider->loadUserByIdentifier('admin');
    }

    public function testEnabledAuthReadsFileAndDelegatesItsContents(): void
    {
        $username = 'admin';
        $password = 'secret';
        $roles = ['ROLE_ADMIN'];
        $contentEncoded = json_encode([[
            'username' => $username,
            'password' => $password,
            'roles' => $roles,
        ]]);
        $content = [
            $username => [
                'password' => $password,
                'roles' => $roles,
            ],
        ];
        $this->addFile('users.json', $contentEncoded);
        $parser = $this->createMock(AdminUserParserInterface::class);
        $parser
            ->expects($this->once())
            ->method('parse')
            ->with($contentEncoded)
            ->willReturn($content);

        $provider = (new InMemoryUserProviderFactory($parser))->create(true, $this->vfsRoot->url() . '/users.json');

        $user = $provider->loadUserByIdentifier($username);
        $this->assertSame($password, $user->getPassword());
        $this->assertSame($roles, $user->getRoles());
    }

    public function testEnabledAuthRequiresUsersFileBeforeDelegating(): void
    {
        $parser = $this->createMock(AdminUserParserInterface::class);
        $parser->expects($this->never())->method('parse');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('missing or unreadable');

        (new InMemoryUserProviderFactory($parser))->create(true, $this->vfsRoot->url() . '/missing.json');
    }

    private function addFile(string $name, string $contents): void
    {
        $file = new vfsStreamFile($name);
        $file->setContent($contents);
        $this->vfsRoot->addChild($file);
    }
}
