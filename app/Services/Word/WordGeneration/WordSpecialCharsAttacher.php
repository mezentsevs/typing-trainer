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

        $available = $this->getAvailableSpecials($language, $availableChars);
        $type = $this->getSpecialCharType($available);

        return match ($type) {
            'none' => $body,
            'single' => $this->addSingleSpecial($body, $available),
            'paired' => $this->addPairedSpecials($body, $available),
        };
    }

    private function getAvailableSpecials(string $language, array $availableChars): array
    {
        $allowed = $this->languageRegistry->get($language)?->getSpecials() ?? [];

        return array_intersect($availableChars, $allowed);
    }

    private function getSpecialCharType(array $availableSpecials): string
    {
        $single = $this->getAvailableSingleSpecials($availableSpecials);
        $openingPaired = $this->getAvailableOpeningPairedSpecials($availableSpecials);

        $types = ['none'];

        if (!empty($single)) {
            $types[] = 'single';
        }

        if (!empty($openingPaired)) {
            $types[] = 'paired';
        }

        return $types[array_rand($types)];
    }

    private function getAvailableSingleSpecials(array $availableSpecials): array
    {
        $paired = array_merge(
            array_keys(WordDataProvider::PAIRED),
            array_values(WordDataProvider::PAIRED),
        );

        return array_diff($availableSpecials, $paired);
    }

    private function getAvailableOpeningPairedSpecials(array $availableSpecials): array
    {
        $opening = array_keys(WordDataProvider::PAIRED);
        $availableOpening = array_intersect($availableSpecials, $opening);

        return array_filter($availableOpening, function ($opening) use ($availableSpecials) {
            return in_array(WordDataProvider::PAIRED[$opening], $availableSpecials, true);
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
