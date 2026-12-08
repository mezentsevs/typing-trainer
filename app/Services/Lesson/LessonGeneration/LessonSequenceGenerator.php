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
        $availableCharsString = '';
        $result = [];

        for ($i = 0; $i < $lessonCount; $i++) {
            $lessonNumber = $i + 1;
            $remainingLessonCount = $lessonCount - $i;

            $newCharsCount = $this->calculateNewCharsCount($introductionOrderCount, $remainingLessonCount);
            $newChars = array_splice($unassignedChars, 0, $newCharsCount);

            if (empty($newChars)) {
                $newChars = $introductionOrder;
            }

            $newCharsString = implode('', $newChars);
            $availableCharsString .= $newCharsString;
            $length = $this->calculateLessonLength($lessonNumber, $lessonCount);

            $result[] = new LessonBlueprint(
                $language,
                $lessonNumber,
                $lessonCount,
                $availableCharsString,
                $newCharsString,
                $length,
            );
        }

        return $result;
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
