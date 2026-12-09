<?php

namespace App\Services\Lesson\LessonGeneration\ValueObjects;

class LessonBlueprint
{
    public function __construct(
        public readonly string $language,
        public readonly int $number,
        public readonly int $count,
        public readonly string $availableChars,
        public readonly string $newChars,
        public readonly int $length,
    ) {
    }
}
