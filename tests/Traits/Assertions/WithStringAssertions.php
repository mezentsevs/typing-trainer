<?php

namespace Tests\Traits\Assertions;

use PHPUnit\Framework\Assert;

trait WithStringAssertions
{
    protected function assertUniqueStrings(array $strings, string $message = 'Strings should be unique.'): void
    {
        $uniqueStrings = array_unique($strings);

        Assert::assertCount(
            count($strings),
            $uniqueStrings,
            $message,
        );
    }
}
