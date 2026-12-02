<?php

namespace App\Services\Word\WordGeneration;

use App\Helpers\RandomHelper;
use App\Languages\Registry\LanguageRegistry;

class WordSpecialCharsAttacher
{
    public function __construct(
        private WordDataProvider $wordDataProvider,
        private LanguageRegistry $languageRegistry,
    ) {
    }

    public function attach(string $body, array $availableChars, string $language): string
    {
        if (empty($body)) {
            return '';
        }

        $availableSpecialChars = $this->getAvailableSpecials($availableChars, $language);
        $specialCharType = $this->getSpecialCharType($availableSpecialChars);

        if ($specialCharType === 'none') {
            return $body;
        }

        if ($specialCharType === 'single') {
            return $this->addSingleSpecial($body, $availableSpecialChars);
        }

        return $this->addPairedSpecials($body, $availableSpecialChars);
    }

    private function getAvailableSpecials(array $availableChars, string $language): array
    {
        $allowedSpecialChars = $this->languageRegistry->get($language)?->getSpecials() ?? [];

        return array_filter($availableChars, function ($char) use ($allowedSpecialChars) {
            return in_array($char, $allowedSpecialChars, true);
        });
    }

    private function getSpecialCharType(array $availableSpecialChars): string
    {
        $singleSpecialChars = $this->getAvailableSingleSpecials($availableSpecialChars);
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedSpecials($availableSpecialChars);

        $totalOptions = ['none'];

        if (!empty($singleSpecialChars)) {
            $totalOptions[] = 'single';
        }

        if (!empty($availableOpeningPairedChars)) {
            $totalOptions[] = 'paired';
        }

        return $totalOptions[array_rand($totalOptions)];
    }

    private function getAvailableSingleSpecials(array $availableSpecialChars): array
    {
        $pairedSymbolChars = array_merge(
            array_keys(WordDataProvider::PAIRED),
            array_values(WordDataProvider::PAIRED),
        );

        return array_diff($availableSpecialChars, $pairedSymbolChars);
    }

    private function getAvailableOpeningPairedSpecials(array $availableSpecialChars): array
    {
        $availableOpeningPairedChars = array_intersect(
            array_keys(WordDataProvider::PAIRED),
            $availableSpecialChars,
        );

        return array_filter($availableOpeningPairedChars, function ($openingChar) use ($availableSpecialChars) {
            return in_array(WordDataProvider::PAIRED[$openingChar], $availableSpecialChars, true);
        });
    }

    private function addSingleSpecial(string $body, array $availableSpecialChars): string
    {
        $singleSpecialChars = $this->getAvailableSingleSpecials($availableSpecialChars);
        $specialChar = $singleSpecialChars[array_rand($singleSpecialChars)];

        if ($this->wordDataProvider->isPunctuation($specialChar)) {
            return $body . $specialChar;
        }

        return RandomHelper::flipCoin() ? $specialChar . $body : $body . $specialChar;
    }

    private function addPairedSpecials(string $body, array $availableSpecialChars): string
    {
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedSpecials($availableSpecialChars);
        $openingChar = $availableOpeningPairedChars[array_rand($availableOpeningPairedChars)];
        $closingChar = WordDataProvider::PAIRED[$openingChar];

        return $openingChar . $body . $closingChar;
    }
}
