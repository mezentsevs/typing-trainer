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
            'single' => $this->attachSingleSpecial($body, $available),
            'paired' => $this->attachPairedSpecials($body, $available),
        };
    }

    private function getAvailableSpecials(string $language, array $availableChars): array
    {
        $specials = $this->languageRegistry->get($language)?->getSpecials() ?? [];

        return array_intersect($availableChars, $specials);
    }

    private function getSpecialCharType(array $availableSpecials): string
    {
        $singles = $this->getAvailableSingleSpecials($availableSpecials);
        $openingPaired = $this->getAvailableOpeningPairedSpecials($availableSpecials);

        $types = ['none'];

        if (!empty($singles)) {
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

        return array_filter($availableOpening, function (string $opening) use ($availableSpecials): bool {
            return in_array(WordDataProvider::PAIRED[$opening], $availableSpecials, true);
        });
    }

    private function attachSingleSpecial(string $body, array $availableSpecials): string
    {
        $singles = $this->getAvailableSingleSpecials($availableSpecials);
        $single = $singles[array_rand($singles)];

        if ($this->wordDataProvider->isPunctuation($single)) {
            return $body . $single;
        }

        return RandomHelper::flipCoin() ? $single . $body : $body . $single;
    }

    private function attachPairedSpecials(string $body, array $availableSpecials): string
    {
        $availableOpening = $this->getAvailableOpeningPairedSpecials($availableSpecials);
        $opening = $availableOpening[array_rand($availableOpening)];
        $closing = WordDataProvider::PAIRED[$opening];

        return $opening . $body . $closing;
    }
}
