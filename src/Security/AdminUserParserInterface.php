<?php

declare(strict_types=1);

namespace Playbloom\Security;

interface AdminUserParserInterface
{
    /**
     * @return array<string, array{password: string, roles: list<string>, enabled: bool}>
     */
    public function parse(string $json): array;
}
