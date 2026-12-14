<?php

namespace App\Services\Lesson\LessonGeneration;

use App\Helpers\RandomHelper;
use App\Helpers\StringHelper;
use App\Services\Lesson\LessonGeneration\ValueObjects\LessonBlueprint;
use App\Services\Word\WordService;

class LessonTextGenerator
{
    private const string ENCODING = 'UTF-8';
    private const string WORD_SEPARATOR = ' ';
    private const string LINE_SEPARATOR = "\n";
    private const int MIN_WORDS_PER_LINE = 2;
    private const int MAX_WORDS_PER_LINE = 8;
    private const int WORDS_PER_PAIR = 2;
    private const int MIN_WORD_LENGTH_TO_COUNT = 3;

    private int $wordsPerLine = 0;
    private int $currentWordsPerLine = 0;

    public function __construct(private WordService $wordService)
    {
    }

    public function generate(LessonBlueprint $blueprint): string
    {
        if (empty($blueprint->availableChars)) {
            return '';
        }

        $this->setupWordsPerLine();

        $availableChars = mb_str_split($blueprint->availableChars, 1, self::ENCODING);
        $newChars = mb_str_split($blueprint->newChars, 1, self::ENCODING);
        $wordsAdded = 0;
        $isFirstOfPair = true;
        $baseWord = null;
        $result = '';
        while (mb_strlen($result, self::ENCODING) < $blueprint->length) {
            $separator = null;

            if ($wordsAdded > 0) {
                $separator = $this->resolveSeparator();

                if ($separator === self::LINE_SEPARATOR) {
                    $this->setupWordsPerLine();
                }

                if ($this->willResultOverflowWithSeparator($result, $separator, $blueprint->length)) {
                    break;
                }

                $result .= $separator;
            }

            if ($isFirstOfPair) {
                $baseWord = $this->wordService->generate($blueprint->language, $availableChars, $newChars);
                $currentWord = $baseWord;
                $isFirstOfPair = false;

                if ($this->willResultOverflowWithWordsPair($result, $currentWord, $separator, $blueprint->length)) {
                    break;
                }

                if ($this->willLineOverflowWithWordsPair()) {
                    $result .= self::LINE_SEPARATOR;
                    $this->setupWordsPerLine();
                }
            } else {
                $currentWord = $baseWord;
                $isFirstOfPair = true;
            }

            $remainingLength = $blueprint->length - mb_strlen($result, self::ENCODING);
            $currentWord = StringHelper::truncate($currentWord, $remainingLength, self::ENCODING);
            $result .= $currentWord;

            if (mb_strlen($currentWord, self::ENCODING) >= self::MIN_WORD_LENGTH_TO_COUNT) {
                $wordsAdded++;
                $this->currentWordsPerLine++;
            }
        }

        $result = $this->formatText($result, $blueprint->length);

        return $result;
    }

    private function setupWordsPerLine(): void
    {
        $this->wordsPerLine = RandomHelper::rollRange(self::MIN_WORDS_PER_LINE, self::MAX_WORDS_PER_LINE);
        $this->currentWordsPerLine = 0;
    }

    private function resolveSeparator(): string
    {
        return $this->currentWordsPerLine >= $this->wordsPerLine
            ? self::LINE_SEPARATOR
            : self::WORD_SEPARATOR;
    }

    private function willResultOverflowWithSeparator(string $result, string $separator, int $length): bool
    {
        return mb_strlen($result, self::ENCODING) + mb_strlen($separator, self::ENCODING) > $length;
    }

    private function willResultOverflowWithWordsPair(
        string $result,
        string $word,
        ?string $separator,
        int $length,
    ): bool {
        $wordsLength = self::WORDS_PER_PAIR * mb_strlen($word, self::ENCODING);
        $lineBreakReserveLength = $separator !== null ? mb_strlen($separator, self::ENCODING) : 0;

        $projectedLength = mb_strlen($result, self::ENCODING)
            + $wordsLength
            + mb_strlen(self::WORD_SEPARATOR, self::ENCODING)
            + $lineBreakReserveLength;

        return $projectedLength > $length;
    }

    private function willLineOverflowWithWordsPair(): bool
    {
        return $this->currentWordsPerLine + self::WORDS_PER_PAIR > $this->wordsPerLine;
    }

    private function formatText(string $text, int $length): string
    {
        $lines = array_filter(
            array_map('rtrim', explode(self::LINE_SEPARATOR, $text)),
            fn (string $line): bool => !empty($line),
        );

        $text = rtrim(
            StringHelper::truncate(implode(self::LINE_SEPARATOR, $lines), $length, self::ENCODING),
            self::LINE_SEPARATOR,
        );

        return $text;
    }
}
