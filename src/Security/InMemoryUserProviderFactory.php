<?php

namespace Playbloom\Security;

use Symfony\Component\Security\Core\User\InMemoryUserProvider;

final readonly class InMemoryUserProviderFactory
{
    public function __construct(
        private AdminUserParserInterface $parser,
    ) {
    }

    public function create(bool $adminAuth, string $usersFile): InMemoryUserProvider
    {
        if (!$adminAuth) {
            return new InMemoryUserProvider();
        }

        if (!is_file($usersFile) || !is_readable($usersFile)) {
            throw new \RuntimeException(sprintf('Administrator users file "%s" is missing or unreadable.', $usersFile));
        }

        $contents = file_get_contents($usersFile);
        if (false === $contents) {
            throw new \RuntimeException(sprintf('Unable to read administrator users file "%s".', $usersFile));
        }

        return new InMemoryUserProvider($this->parser->parse($contents));
    }
}
