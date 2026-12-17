<?php

namespace App\Providers;

use App\Services\Test\TestGeneration\Strategies\TestRetrieveAiCloudStrategy;
use App\Services\Test\TestGeneration\Strategies\TestRetrieveAiLocalStrategy;
use App\Services\Test\TestGeneration\Strategies\TestRetrieveDatabaseStrategy;
use App\Services\Test\TestGeneration\Strategies\TestRetrieveFileStrategy;
use App\Services\Test\TestGeneration\TestGenerationOrchestrator;
use App\Services\Test\TestService;
use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;

class TestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TestService::class, function (Container $app): TestService {
            return new TestService($app->make(TestGenerationOrchestrator::class));
        });

        $this->app->tag([
            TestRetrieveAiLocalStrategy::class,
            TestRetrieveAiCloudStrategy::class,
            TestRetrieveFileStrategy::class,
            TestRetrieveDatabaseStrategy::class,
        ], 'testRetrieveStrategies');

        $this->app->bind(TestGenerationOrchestrator::class, function (Container $app): TestGenerationOrchestrator {
            return new TestGenerationOrchestrator(
                iterator_to_array($app->tagged('testRetrieveStrategies'), false),
            );
        });
    }
}
