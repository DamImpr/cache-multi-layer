<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests\Entity;

use CacheMultiLayer\Interface\Cacheable;
use Override;
use UnexpectedValueException;

/**
 * test class, used only for the phpunit test suite.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class Foo implements Cacheable
{
    private ?int $x = null;

    private ?string $y = null;

    /** @var array<mixed> */
    private array $z = [];

    private ?self $foo = null;

    public function setX(?int $x): static
    {
        $this->x = $x;

        return $this;
    }

    public function setY(?string $y): static
    {
        $this->y = $y;

        return $this;
    }

    /**
     * @param array<mixed> $z
     */
    public function setZ(array $z): static
    {
        $this->z = $z;

        return $this;
    }

    public function setFoo(?self $foo): static
    {
        $this->foo = $foo;

        return $this;
    }

    public function equals(mixed $foo): bool
    {
        if (!$foo instanceof self) {
            return false;
        }

        if ($this->x !== $foo->x || $this->y !== $foo->y) {
            return false;
        }

        foreach ($this->z as $key => $val) {
            if (!\array_key_exists($key, $foo->z) || $val !== $foo->z[$key]) {
                return false;
            }
        }

        if (!$this->foo instanceof self) {
            return !$foo->foo instanceof self;
        }

        return $this->foo->equals($foo->foo);
    }

    #[Override]
    public function serialize(): string
    {
        return json_encode([
            'x' => $this->x, 'y' => $this->y, 'z' => $this->z, 'foo' => $this->foo?->serialize(),
        ], \JSON_THROW_ON_ERROR);
    }

    #[Override]
    public function unserialize(string $serialized): void
    {
        $data = json_decode($serialized, associative: true, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($data)) {
            throw new UnexpectedValueException('invalid serialized Foo');
        }

        $x = $data['x'] ?? null;
        $y = $data['y'] ?? null;
        $z = $data['z'] ?? [];
        $foo = $data['foo'] ?? null;
        if ((null !== $x && !\is_int($x)) || (null !== $y && !\is_string($y)) || !\is_array($z) || (null !== $foo && !\is_string($foo))) {
            throw new UnexpectedValueException('invalid serialized Foo');
        }

        $this->x = $x;
        $this->y = $y;
        $this->z = $z;
        if (null !== $foo) {
            $this->foo = new self();
            $this->foo->unserialize($foo);
        }
    }
}
