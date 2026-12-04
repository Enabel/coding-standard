<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests;

/**
 * Typed access to nested arrays decoded from YAML or JSON.
 */
trait DigTrait
{
    private static function dig(mixed $data, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            self::assertIsArray($data);
            self::assertArrayHasKey($key, $data);
            $data = $data[$key];
        }

        return $data;
    }

    /**
     * @return array<mixed>
     */
    private static function digArray(mixed $data, string ...$keys): array
    {
        $value = self::dig($data, ...$keys);
        self::assertIsArray($value);

        return $value;
    }
}
