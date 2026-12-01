<?php

namespace App\Providers;

use App\Languages\Registry\LanguageRegistry;
use App\Services\Word\WordGeneration\WordBodyGenerator;
use App\Services\Word\WordGeneration\WordCharDataProvider;
use App\Services\Word\WordGeneration\WordCharSelector;
use App\Services\Word\WordGeneration\WordCharSetsInitializer;
use App\Services\Word\WordGeneration\WordGenerationOrchestrator;
use App\Services\Word\WordGeneration\WordSpecialCharsAttacher;
use App\Services\Word\WordService;
use Illuminate\Support\ServiceProvider;

class WordServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WordService::class, function ($app) {
            return new WordService($app->make(WordGenerationOrchestrator::class));
        });

        $this->app->bind(WordGenerationOrchestrator::class, function ($app) {
            return new WordGenerationOrchestrator(
                $app->make(WordCharSetsInitializer::class),
                $app->make(WordBodyGenerator::class),
                $app->make(WordSpecialCharsAttacher::class),
            );
        });

        $this->app->bind(WordCharSetsInitializer::class, function ($app) {
            return new WordCharSetsInitializer($app->make(WordCharDataProvider::class));
        });

        $this->app->bind(WordBodyGenerator::class, function ($app) {
            return new WordBodyGenerator($app->make(WordCharSelector::class));
        });

        $this->app->bind(WordSpecialCharsAttacher::class, function ($app) {
            return new WordSpecialCharsAttacher(
                $app->make(WordCharDataProvider::class),
                $app->make(LanguageRegistry::class),
            );
        });
    }
}
