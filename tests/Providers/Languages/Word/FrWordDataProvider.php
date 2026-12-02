<?php

namespace Tests\Providers\Languages\Word;

use App\Languages\FrLanguage;
use Tests\Providers\Languages\Word\Contracts\LanguageWordDataProvider;

class FrWordDataProvider extends LanguageWordDataProvider
{
    protected const string LANGUAGE_CLASS = FrLanguage::class;

    protected const array AVAILABLE_CHARS = ['a', 'b', 'c', 'd', 'e', 'é', 'è', 'ç', '1', '2', '!', '?'];

    protected const array NEW_CHARS = ['a', 'b', 'é'];

    protected const string PAIRED_BASE_CHAR = 'a';
}
