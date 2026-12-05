<?php

namespace Tests\Traits\Assertions;

use ReflectionClass;
use Tests\Traits\Assertions\WithStringAssertions;

trait WithConstantAssertions
{
    use WithStringAssertions;

    protected function assertUniqueConstantKeys(
        string $className,
        string $constantName,
        string $message = 'Constant keys should be unique.',
    ): void {
        $file = file_get_contents(new ReflectionClass($className)->getFileName());

        preg_match("/{$constantName}\s*=\s*\[(.*?)\];/s", $file, $matches);
        preg_match_all("/'([^']+)'\s*=>/", $matches[1], $keys);

        $this->assertUniqueStrings($keys[1], $message);
    }
}
