<?php

namespace App\Services\Lesson\LessonGeneration\ValueObjects;

class LessonBlueprint
{
    public function __construct(
        public readonly int $number,
        public readonly int $count,
        public readonly string $language,
        public readonly string $newChars,
        public readonly string $availableChars,
        public readonly int $length,
    ) {
    }
}
