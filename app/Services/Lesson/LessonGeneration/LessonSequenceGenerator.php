<?php

namespace App\Services\Lesson\LessonGeneration;

use App\Languages\Registry\LanguageRegistry;
use App\Services\Lesson\LessonGeneration\ValueObjects\LessonBlueprint;

class LessonSequenceGenerator
{
    private const int MIN_LESSON_LENGTH = 100;
    private const int MAX_LESSON_LENGTH = 300;

    public function __construct(private LanguageRegistry $languageRegistry)
    {
    }

    public function generate(string $language, int $lessonCount): array
    {
        $introductionOrder = $this->languageRegistry->getSupportedOrDefault($language)->getIntroductionOrder();

        if (empty($introductionOrder)) {
            return [];
        }

        $introductionOrderCount = count($introductionOrder);

        $unassignedChars = $introductionOrder;
        $lessonBlueprints = [];
        $availableCharsString = '';

        for ($i = 0; $i < $lessonCount; $i++) {
            $newCharsCount = $this->calculateNewCharsCount($introductionOrderCount, $lessonCount - $i);
            $newChars = array_splice($unassignedChars, 0, $newCharsCount);

            if (empty($newChars)) {
                $newChars = $introductionOrder;
            }

            $newCharsString = implode('', $newChars);
            $availableCharsString .= $newCharsString;
            $length = $this->calculateLessonLength($i + 1, $lessonCount);

            $lessonBlueprints[] = new LessonBlueprint(
                $language,
                $i + 1,
                $lessonCount,
                $availableCharsString,
                $newCharsString,
                $length,
            );
        }

        return $lessonBlueprints;
    }

    private function calculateNewCharsCount(int $introductionOrderCount, int $remainingLessonCount): int
    {
        return max(1, (int)ceil($introductionOrderCount / max(1, $remainingLessonCount)));
    }

    private function calculateLessonLength(int $lessonNumber, int $lessonCount): int
    {
        $min = self::MIN_LESSON_LENGTH;
        $max = self::MAX_LESSON_LENGTH;

        if ($lessonCount <= 1) {
            return $min;
        }

        return $min + (int)(($max - $min) * ($lessonNumber - 1) / ($lessonCount - 1));
    }
}
