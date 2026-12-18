<?php

namespace App\Services\Lesson\LessonGeneration;

use App\Helpers\RandomHelper;
use App\Services\Lesson\LessonGeneration\ValueObjects\LessonBlueprint;
use App\Services\Word\WordService;
use Exception;

class LessonTextGenerator
{
    private const string ENCODING = 'UTF-8';
    private const string WORD_SEPARATOR = ' ';
    private const string LINE_SEPARATOR = "\n";
    private const int MIN_WORDS_PER_LINE = 2;
    private const int MAX_WORDS_PER_LINE = 8;
    private const int WORDS_PER_PAIR = 2;

    private int $wordsPerLine = 0;
    private int $currentWordsPerLine = 0;
    private bool $isFirstOfPair = true;
    private ?string $word = null;
    private string $result = '';

    public function __construct(private WordService $wordService)
    {
    }

    public function generate(LessonBlueprint $blueprint): string
    {
        if (empty($blueprint->availableChars)) {
            return '';
        }

        $this->initialize();

        $availableChars = mb_str_split($blueprint->availableChars, 1, self::ENCODING);
        $newChars = mb_str_split($blueprint->newChars, 1, self::ENCODING);

        while ($this->getResultLength() < $blueprint->length) {
            $separator = null;

            if ($this->result !== '') {
                $separator = $this->resolveSeparator();

                if ($this->willResultOverflowWithSeparator($separator, $blueprint->length)) {
                    break;
                }
            }

            if ($this->isFirstOfPair) {
                $this->isFirstOfPair = false;

                $this->generateWord($blueprint->language, $availableChars, $newChars);

                if ($this->willResultOverflowWithWordsPair($separator, $blueprint->length)) {
                    break;
                }
            } else {
                $this->isFirstOfPair = true;
            }

            if ($separator !== null) {
                $this->result .= $separator;

                if ($separator === self::LINE_SEPARATOR) {
                    $this->setupWordsPerLine();
                }
            }

            $this->result .= $this->word;
            $this->currentWordsPerLine++;
        }

        return $this->result;
    }

    private function initialize(): void
    {
        $this->setupWordsPerLine();
        $this->isFirstOfPair = true;
        $this->word = null;
        $this->result = '';
    }

    private function setupWordsPerLine(): void
    {
        $this->wordsPerLine = RandomHelper::rollRange(self::MIN_WORDS_PER_LINE, self::MAX_WORDS_PER_LINE);
        $this->currentWordsPerLine = 0;
    }

    private function getResultLength(): int
    {
        return mb_strlen($this->result, self::ENCODING);
    }

    private function resolveSeparator(): string
    {
        $isLineFull = ($this->isFirstOfPair && $this->willLineOverflowWithWordsPair())
            || $this->isWordsPerLineReached();

        return $isLineFull ? self::LINE_SEPARATOR : self::WORD_SEPARATOR;
    }

    private function willLineOverflowWithWordsPair(): bool
    {
        return $this->currentWordsPerLine + self::WORDS_PER_PAIR > $this->wordsPerLine;
    }

    private function isWordsPerLineReached(): bool
    {
        return $this->currentWordsPerLine >= $this->wordsPerLine;
    }

    private function willResultOverflowWithSeparator(string $separator, int $length): bool
    {
        return $this->getResultLength() + mb_strlen($separator, self::ENCODING) > $length;
    }

    private function generateWord(string $language, array $availableChars, array $newChars): void
    {
        $this->word = $this->wordService->generate($language, $availableChars, $newChars);

        if ($this->word === '') {
            throw new Exception('Generated word must not be empty.');
        }
    }

    private function willResultOverflowWithWordsPair(?string $separator, int $length): bool
    {
        $expectedLength = $this->getResultLength()
            + mb_strlen($this->word, self::ENCODING) * self::WORDS_PER_PAIR
            + mb_strlen(self::WORD_SEPARATOR, self::ENCODING)
            + ($separator !== null ? mb_strlen($separator, self::ENCODING) : 0);

        return $expectedLength > $length;
    }
}
