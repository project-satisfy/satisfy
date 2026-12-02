<?php

namespace Playbloom\Security;

final readonly class AdminUserParser implements AdminUserParserInterface
{
    public function __construct(
        private AdminUserDeserializerInterface $deserializer,
        private AdminUserNormalizerInterface $normalizer,
    ) {
    }

    public function parse(string $json): array
    {
        return $this->normalizer->normalize($this->deserializer->deserialize($json));
    }
}
