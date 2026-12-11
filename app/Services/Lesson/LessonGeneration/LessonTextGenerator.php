<?php

namespace App\Services\Lesson\LessonGeneration;

use App\Helpers\RandomHelper;
use App\Services\Lesson\LessonGeneration\ValueObjects\LessonBlueprint;
use App\Services\Word\WordService;

class LessonTextGenerator
{
    private const string ENCODING = 'UTF-8';
    private const int MIN_WORDS_PER_LINE = 2;
    private const int MAX_WORDS_PER_LINE = 8;
    private const int WORDS_BEFORE_NEWLINE = 2;
    private const int MIN_WORD_LENGTH_TO_COUNT = 3;

    public function __construct(private WordService $wordService)
    {
    }

    public function generate(LessonBlueprint $blueprint): string
    {
        if (empty($blueprint->availableChars)) {
            return '';
        }

        $currentLineWords = RandomHelper::rollRange(self::MIN_WORDS_PER_LINE, self::MAX_WORDS_PER_LINE);
        $availableChars = mb_str_split($blueprint->availableChars, 1, self::ENCODING);
        $newChars = mb_str_split($blueprint->newChars, 1, self::ENCODING);
        $wordsAdded = 0;
        $lineWordCount = 0;
        $isFirstOfPair = true;
        $baseWord = null;
        $result = '';
        while (mb_strlen($result) < $blueprint->length) {
            if ($wordsAdded > 0) {
                $separator = $this->determineSeparator($lineWordCount, $currentLineWords);
                if ($separator === "\n") {
                    $lineWordCount = 0;
                    $currentLineWords = RandomHelper::rollRange(self::MIN_WORDS_PER_LINE, self::MAX_WORDS_PER_LINE);
                }

                if (mb_strlen($result) + mb_strlen($separator) > $blueprint->length) {
                    break;
                }

                $result .= $separator;
            }

            if ($isFirstOfPair) {
                $baseWord = $this->wordService->generate($blueprint->language, $availableChars, $newChars);
                $currentWord = $baseWord;
                $isFirstOfPair = false;

                $remainingAfterFirst = $blueprint->length - mb_strlen($result) - mb_strlen($currentWord);

                if ($wordsAdded > 0) {
                    $remainingAfterFirst -= mb_strlen($separator ?? ' ');
                }

                $remainingAfterSecond = $remainingAfterFirst - mb_strlen(' ') - mb_strlen($currentWord);

                if ($remainingAfterFirst < 0 || $remainingAfterSecond < 0) {
                    break;
                }

                if ($lineWordCount + self::WORDS_BEFORE_NEWLINE > $currentLineWords) {
                    $result .= "\n";
                    $lineWordCount = 0;
                    $currentLineWords = RandomHelper::rollRange(self::MIN_WORDS_PER_LINE, self::MAX_WORDS_PER_LINE);
                }
            } else {
                $currentWord = $baseWord;
                $isFirstOfPair = true;
            }

            $remainingLength = $blueprint->length - mb_strlen($result);

            if (mb_strlen($currentWord) > $remainingLength) {
                $currentWord = mb_substr($currentWord, 0, $remainingLength);
            }

            $result .= $currentWord;

            if (mb_strlen($currentWord) >= self::MIN_WORD_LENGTH_TO_COUNT) {
                $wordsAdded++;
                $lineWordCount++;
            }
        }

        $result = $this->formatText($result, $blueprint->length);

        return $result;
    }

    private function determineSeparator(int $lineWordCount, int $currentLineWords): string
    {
        return $lineWordCount >= $currentLineWords ? "\n" : ' ';
    }

    private function formatText(string $text, int $length): string
    {
        $lines = array_map('rtrim', explode("\n", $text));
        $text = implode("\n", array_filter($lines, fn (string $line): bool => !empty($line)));

        return rtrim(mb_substr($text, 0, $length), "\n");
    }
}
