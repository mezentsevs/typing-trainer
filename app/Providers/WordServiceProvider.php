<?php

namespace App\Providers;

use App\Languages\Registry\LanguageRegistry;
use App\Services\Word\WordGeneration\WordBodyGenerator;
use App\Services\Word\WordGeneration\WordCharSelector;
use App\Services\Word\WordGeneration\WordCharSetsInitializer;
use App\Services\Word\WordGeneration\WordDataProvider;
use App\Services\Word\WordGeneration\WordGenerationOrchestrator;
use App\Services\Word\WordGeneration\WordSpecialCharsAttacher;
use App\Services\Word\WordService;
use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;

class WordServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WordService::class, function (Container $app): WordService {
            return new WordService($app->make(WordGenerationOrchestrator::class));
        });

        $this->app->bind(WordGenerationOrchestrator::class, function (Container $app): WordGenerationOrchestrator {
            return new WordGenerationOrchestrator(
                $app->make(WordCharSetsInitializer::class),
                $app->make(WordBodyGenerator::class),
                $app->make(WordSpecialCharsAttacher::class),
            );
        });

        $this->app->bind(WordCharSetsInitializer::class, function (Container $app): WordCharSetsInitializer {
            return new WordCharSetsInitializer($app->make(WordDataProvider::class));
        });

        $this->app->bind(WordBodyGenerator::class, function (Container $app): WordBodyGenerator {
            return new WordBodyGenerator($app->make(WordCharSelector::class));
        });

        $this->app->bind(WordSpecialCharsAttacher::class, function (Container $app): WordSpecialCharsAttacher {
            return new WordSpecialCharsAttacher(
                $app->make(WordDataProvider::class),
                $app->make(LanguageRegistry::class),
            );
        });
    }
}
