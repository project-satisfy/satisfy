<?php

namespace Playbloom\Tests\Security;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Playbloom\Security\AdminUserDeserializer;
use Playbloom\Security\Model\AdminUser;
use Symfony\Component\Serializer\Encoder\JsonDecode;
use Symfony\Component\Serializer\Exception\NotEncodableValueException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AdminUserDeserializerTest extends TestCase
{
    public function testItDeserializesAndValidatesEachUser(): void
    {
        $json = 'admin users';
        $users = [
            new AdminUser('admin', 'secret', ['ROLE_ADMIN']),
            new AdminUser('reader', 'read', ['ROLE_USER'], false),
        ];

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer
            ->expects($this->once())
            ->method('deserialize')
            ->with($json, AdminUser::class.'[]', 'json', [
                AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                AbstractNormalizer::REQUIRE_ALL_PROPERTIES => true,
                JsonDecode::ASSOCIATIVE => true,
            ])
            ->willReturn($users);

        $validatedUsers = [];
        $validator = $this->createMock(ValidatorInterface::class);
        $validator
            ->expects($this->exactly(2))
            ->method('validate')
            ->willReturnCallback(static function (AdminUser $user) use (&$validatedUsers): ConstraintViolationListInterface {
                $validatedUsers[] = $user;

                return new ConstraintViolationList();
            });

        $deserializer = $this->createDeserializer($serializer, $validator);

        $this->assertSame($users, $deserializer->deserialize($json));
        $this->assertSame($users, $validatedUsers);
    }

    public function testItRejectsAnEmptyArrayReturnedBySerializer(): void
    {
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer
            ->expects($this->once())
            ->method('deserialize')
            ->willReturn([]);

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects($this->never())->method('validate');

        $this->expectException(NotNormalizableValueException::class);

        $this->createDeserializer($serializer, $validator)->deserialize('ignored');
    }

    public function testItPropagatesSerializerExceptions(): void
    {
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer
            ->expects($this->once())
            ->method('deserialize')
            ->willThrowException(new NotEncodableValueException('Invalid JSON.'));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects($this->never())->method('validate');

        $this->expectException(NotEncodableValueException::class);

        $this->createDeserializer($serializer, $validator)->deserialize('invalid');
    }

    public function testItAggregatesValidationViolations(): void
    {
        $users = [
            new AdminUser('admin', 'secret', ['ROLE_ADMIN']),
            new AdminUser('reader', 'read', ['ROLE_USER']),
        ];

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer
            ->expects($this->once())
            ->method('deserialize')
            ->willReturn($users);

        $violations = [
            ConstraintViolationList::createFromMessage('Invalid admin.'),
            ConstraintViolationList::createFromMessage('Invalid reader.'),
        ];
        $validatedUsers = [];
        $validator = $this->createMock(ValidatorInterface::class);
        $validator
            ->expects($this->exactly(2))
            ->method('validate')
            ->willReturnCallback(static function (AdminUser $user) use (&$validatedUsers, $violations): ConstraintViolationListInterface {
                $index = count($validatedUsers);
                $validatedUsers[] = $user;

                return $violations[$index];
            });

        try {
            $this->createDeserializer($serializer, $validator)->deserialize('admin users');
            self::fail('Validation violations should cause deserialization to fail.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($users, $exception->getValue());
            $this->assertCount(2, $exception->getViolations());
        }

        $this->assertSame($users, $validatedUsers);
    }

    private function createDeserializer(SerializerInterface&MockObject $serializer, ValidatorInterface $validator): AdminUserDeserializer
    {
        return new AdminUserDeserializer($serializer, $validator);
    }
}
