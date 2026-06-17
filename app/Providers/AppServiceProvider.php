<?php

namespace App\Providers;

use App\Contracts\AiProviderInterface;
use App\Contracts\EmbeddingProviderInterface;
use App\Services\OllamaEmbeddingService;
use App\Services\OllamaProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiProviderInterface::class, fn () => new OllamaProvider(
            config('ai.ollama.base_url'),
            config('ai.ollama.model'),
        ));

        $this->app->bind(EmbeddingProviderInterface::class, fn () => new OllamaEmbeddingService(
            config('ai.ollama.base_url'),
            config('ai.embedding.model'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
