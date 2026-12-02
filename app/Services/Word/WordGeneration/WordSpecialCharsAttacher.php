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

    public function attach(string $language, array $availableChars, string $body): string
    {
        if (empty($body)) {
            return '';
        }

        $availableSpecialChars = $this->getAvailableSpecials($language, $availableChars);
        $specialCharType = $this->getSpecialCharType($availableSpecialChars);

        if ($specialCharType === 'none') {
            return $body;
        }

        if ($specialCharType === 'single') {
            return $this->addSingleSpecial($body, $availableSpecialChars);
        }

        return $this->addPairedSpecials($body, $availableSpecialChars);
    }

    private function getAvailableSpecials(string $language, array $availableChars): array
    {
        $allowedSpecialChars = $this->languageRegistry->get($language)?->getSpecials() ?? [];

        return array_filter($availableChars, function ($char) use ($allowedSpecialChars) {
            return in_array($char, $allowedSpecialChars, true);
        });
    }

    private function getSpecialCharType(array $availableSpecials): string
    {
        $singleSpecialChars = $this->getAvailableSingleSpecials($availableSpecials);
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedSpecials($availableSpecials);

        $totalOptions = ['none'];

        if (!empty($singleSpecialChars)) {
            $totalOptions[] = 'single';
        }

        if (!empty($availableOpeningPairedChars)) {
            $totalOptions[] = 'paired';
        }

        return $totalOptions[array_rand($totalOptions)];
    }

    private function getAvailableSingleSpecials(array $availableSpecials): array
    {
        $pairedSymbolChars = array_merge(
            array_keys(WordDataProvider::PAIRED),
            array_values(WordDataProvider::PAIRED),
        );

        return array_diff($availableSpecials, $pairedSymbolChars);
    }

    private function getAvailableOpeningPairedSpecials(array $availableSpecials): array
    {
        $availableOpeningPairedChars = array_intersect(
            array_keys(WordDataProvider::PAIRED),
            $availableSpecials,
        );

        return array_filter($availableOpeningPairedChars, function ($openingChar) use ($availableSpecials) {
            return in_array(WordDataProvider::PAIRED[$openingChar], $availableSpecials, true);
        });
    }

    private function addSingleSpecial(string $body, array $availableSpecials): string
    {
        $singleSpecialChars = $this->getAvailableSingleSpecials($availableSpecials);
        $specialChar = $singleSpecialChars[array_rand($singleSpecialChars)];

        if ($this->wordDataProvider->isPunctuation($specialChar)) {
            return $body . $specialChar;
        }

        return RandomHelper::flipCoin() ? $specialChar . $body : $body . $specialChar;
    }

    private function addPairedSpecials(string $body, array $availableSpecials): string
    {
        $availableOpeningPairedChars = $this->getAvailableOpeningPairedSpecials($availableSpecials);
        $openingChar = $availableOpeningPairedChars[array_rand($availableOpeningPairedChars)];
        $closingChar = WordDataProvider::PAIRED[$openingChar];

        return $openingChar . $body . $closingChar;
    }
}
