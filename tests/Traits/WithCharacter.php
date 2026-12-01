<?php

namespace Tests\Traits;

use App\Languages\Registry\LanguageRegistry;
use App\Services\Word\WordGeneration\WordDataProvider;

trait WithCharacter
{
    protected function getNonPunctuation(string $language): array
    {
        $provider = app(WordDataProvider::class);
        $registry = app(LanguageRegistry::class);

        $candidates = array_unique(array_merge(
            $provider->getAllLetters($language),
            $registry->getSupportedOrDefault($language)->getSpecials(),
            array_keys(WordDataProvider::PAIRED),
            array_values(WordDataProvider::PAIRED),
            range('0', '9'),
            ['', ' ', "\n", "\t"],
        ));

        return array_diff($candidates, WordDataProvider::PUNCTUATION);
    }
}
