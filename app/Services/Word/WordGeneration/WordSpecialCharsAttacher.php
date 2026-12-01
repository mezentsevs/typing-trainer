<?php

namespace App\Services\Word\WordGeneration;

use App\Helpers\RandomHelper;
use App\Languages\Registry\LanguageRegistry;

class WordSpecialCharsAttacher
{
    public function __construct(
        private WordCharDataProvider $wordCharDataProvider,
        private LanguageRegistry $languageRegistry,
    ) {
    }

    public function attach(string $body, array $availableChars, string $language): string
    {
        if (empty($body)) {
            return '';
        }

        $availableSpecialChars = $this->filterSpecialChars($availableChars, $language);
        $specialCharType = $this->determineSpecialCharType($availableSpecialChars);

        if ($specialCharType === 'none') {
            return $body;
        }

        if ($specialCharType === 'single') {
            return $this->addSingleSpecialChar($body, $availableSpecialChars);
        }

        return $this->addPairedSpecialChars($body, $availableSpecialChars);
    }

    private function filterSpecialChars(array $availableChars, string $language): array
    {
        $allowedSpecialChars = $this->languageRegistry->get($language)?->getSpecials() ?? [];

        return array_filter($availableChars, function ($char) use ($allowedSpecialChars) {
            return in_array($char, $allowedSpecialChars, true);
        });
    }

    private function determineSpecialCharType(array $availableSpecialChars): string
    {
        $singleSpecialChars = $this->getSingleSpecialChars($availableSpecialChars);
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedChars($availableSpecialChars);

        $totalOptions = ['none'];

        if (!empty($singleSpecialChars)) {
            $totalOptions[] = 'single';
        }

        if (!empty($availableOpeningPairedChars)) {
            $totalOptions[] = 'paired';
        }

        return $totalOptions[array_rand($totalOptions)];
    }

    private function getSingleSpecialChars(array $availableSpecialChars): array
    {
        $pairedSymbolChars = array_merge(
            array_keys(WordCharDataProvider::PAIRED),
            array_values(WordCharDataProvider::PAIRED),
        );

        return array_diff($availableSpecialChars, $pairedSymbolChars);
    }

    private function getAvailableOpeningPairedChars(array $availableSpecialChars): array
    {
        $availableOpeningPairedChars = array_intersect(
            array_keys(WordCharDataProvider::PAIRED),
            $availableSpecialChars,
        );

        return array_filter($availableOpeningPairedChars, function ($openingChar) use ($availableSpecialChars) {
            return in_array(WordCharDataProvider::PAIRED[$openingChar], $availableSpecialChars, true);
        });
    }

    private function addSingleSpecialChar(string $body, array $availableSpecialChars): string
    {
        $singleSpecialChars = $this->getSingleSpecialChars($availableSpecialChars);
        $specialChar = $singleSpecialChars[array_rand($singleSpecialChars)];

        if ($this->wordCharDataProvider->isPunctuation($specialChar)) {
            return $body . $specialChar;
        }

        return RandomHelper::flipCoin() ? $specialChar . $body : $body . $specialChar;
    }

    private function addPairedSpecialChars(string $body, array $availableSpecialChars): string
    {
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedChars($availableSpecialChars);
        $openingChar = $availableOpeningPairedChars[array_rand($availableOpeningPairedChars)];
        $closingChar = WordCharDataProvider::PAIRED[$openingChar];

        return $openingChar . $body . $closingChar;
    }
}
