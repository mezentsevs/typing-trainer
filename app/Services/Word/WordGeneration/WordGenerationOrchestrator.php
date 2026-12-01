<?php

namespace App\Services\Word\WordGeneration;

use App\Helpers\RandomHelper;

class WordGenerationOrchestrator
{
    public function __construct(
        private WordCharSetsInitializer $wordCharSetsInitializer,
        private WordBodyGenerator $wordBodyGenerator,
        private WordSpecialCharsAttacher $wordSpecialCharsAttacher,
    ) {
    }

    public function generate(string $language, array $availableChars, array $newChars): string
    {
        $charSets = $this->wordCharSetsInitializer->initialize($language, $availableChars, $newChars);

        if (empty($charSets['availableVowels']) && empty($charSets['availableConsonants'])) {
            return '';
        }

        $length = RandomHelper::rollRange(
            WordCharDataProvider::MIN_BODY_LENGTH,
            WordCharDataProvider::MAX_BODY_LENGTH,
        );

        $body = $this->wordBodyGenerator->generate($charSets, $length);

        return $this->wordSpecialCharsAttacher->attach($body, $availableChars, $language);
    }
}
