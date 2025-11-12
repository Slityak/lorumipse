<?php

declare(strict_types=1);

namespace Infrastructure\Laravel\Providers;

use Illuminate\Support\ServiceProvider;
use Domain\LanguageModel\Contracts\TemplateRepository;
use Infrastructure\Persistence\FileTemplateRepository;
use Domain\LanguageModel\Services\{
    MorphologyEngine,
    PhonologyEngine,
    GibberizeEngine,
};
use Domain\TextGeneration\TextGenerator;
use Application\UseCases\GenerateInitialText\GenerateInitialTextUseCase;
use Application\UseCases\GenerateSubsequentText\GenerateSubsequentTextUseCase;

/**
 * Domain Service Provider
 *
 * Laravel Dependency Injection konfiguráció a DDD rétegekhez
 */
final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Template Directory konfiguráció
        $this->app->bind('lorumipse.template_dir', function () {
            return base_path('build/text_template');
        });

        // Resource Directory konfiguráció
        $this->app->bind('lorumipse.resource_dir', function () {
            return base_path('resource');
        });

        // Repository
        $this->app->singleton(TemplateRepository::class, function ($app) {
            return new FileTemplateRepository(
                $app->make('lorumipse.template_dir')
            );
        });

        // Phonology Models (Noun, Adj, Verb)
        $this->app->singleton('lorumipse.noun_model', function ($app) {
            $resourceDir = $app->make('lorumipse.resource_dir');
            return PhonologyEngine::createFromFiles([
                $resourceDir . '/dt-noun-back.txt',
                $resourceDir . '/dt-noun-front-round.txt',
                $resourceDir . '/dt-noun-front-unround.txt',
            ]);
        });

        $this->app->singleton('lorumipse.adj_model', function ($app) {
            $resourceDir = $app->make('lorumipse.resource_dir');
            return PhonologyEngine::createFromFiles([
                $resourceDir . '/dt-adj-back.txt',
                $resourceDir . '/dt-adj-front-round.txt',
                $resourceDir . '/dt-adj-front-unround.txt',
            ]);
        });

        $this->app->singleton('lorumipse.verb_model', function ($app) {
            $resourceDir = $app->make('lorumipse.resource_dir');
            return PhonologyEngine::createFromFiles([
                $resourceDir . '/dt-verb-back.txt',
                $resourceDir . '/dt-verb-front-round.txt',
                $resourceDir . '/dt-verb-front-unround.txt',
            ]);
        });

        // Morphology Engine
        $this->app->singleton(MorphologyEngine::class, function () {
            return new MorphologyEngine();
        });

        // Gibberize Engine
        $this->app->singleton(GibberizeEngine::class, function ($app) {
            return new GibberizeEngine(
                $app->make('lorumipse.noun_model'),
                $app->make('lorumipse.adj_model'),
                $app->make('lorumipse.verb_model'),
                $app->make(MorphologyEngine::class),
            );
        });

        // Text Generator (fő Domain Service)
        $this->app->singleton(TextGenerator::class, function ($app) {
            return new TextGenerator(
                $app->make(TemplateRepository::class),
                $app->make(GibberizeEngine::class),
            );
        });

        // Use Cases
        $this->app->bind(GenerateInitialTextUseCase::class, function ($app) {
            return new GenerateInitialTextUseCase(
                $app->make(TextGenerator::class)
            );
        });

        $this->app->bind(GenerateSubsequentTextUseCase::class, function ($app) {
            return new GenerateSubsequentTextUseCase(
                $app->make(TextGenerator::class)
            );
        });
    }

    public function boot(): void
    {
        // Nothing to boot for now
    }
}
