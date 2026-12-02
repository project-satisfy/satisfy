<?php

namespace Playbloom\Security\Model;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AdminUser
{
    public function __construct(
        #[Assert\NotBlank]
        public string $username,
        #[Assert\NotBlank]
        public string $password,
        /** @var list<string> */
        #[Assert\Type('list')]
        #[Assert\Count(min: 1)]
        #[Assert\All([
            new Assert\Type('string'),
            new Assert\NotBlank(),
        ])]
        public array $roles,
        public bool $enabled = true,
    ) {
    }
}
