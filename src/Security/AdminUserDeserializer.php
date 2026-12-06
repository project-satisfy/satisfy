<?php

namespace Playbloom\Security;

use Playbloom\Security\Model\AdminUser;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Serializer\Encoder\JsonDecode;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsAlias(AdminUserDeserializerInterface::class)]
final readonly class AdminUserDeserializer implements AdminUserDeserializerInterface
{
    public function __construct(
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
    ) {
    }

    public function deserialize(string $json): array
    {
        $users = $this->serializer->deserialize(
            $json,
            AdminUser::class.'[]',
            'json',
            [
                AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                AbstractNormalizer::REQUIRE_ALL_PROPERTIES => true,
                JsonDecode::ASSOCIATIVE => true,
            ],
        );

        if ([] === $users) {
            throw new NotNormalizableValueException('Administrator users must not be empty.');
        }

        $violations = new ConstraintViolationList();
        foreach ($users as $user) {
            $violations->addAll($this->validator->validate($user));
        }

        if (0 < count($violations)) {
            throw new ValidationFailedException($users, $violations);
        }

        return $users;
    }
}
