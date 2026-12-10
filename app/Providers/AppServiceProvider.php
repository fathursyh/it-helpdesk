<?php

namespace App\Providers;

use App\Support\Toast;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMacros();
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

    /**
     * Configure application macros.
     */
    protected function configureMacros(): void
    {
        RedirectResponse::macro(
            'withToast',
            /**
             * @param  array<string, mixed>|null  $link
             * @param  array<string, mixed>|null  $action
             */
            function (
                string $text,
                ?string $heading = null,
                int $duration = 5000,
                ?string $variant = null,
                ?string $position = null,
                ?array $link = null,
                ?array $action = null,
            ): RedirectResponse {
                Toast::flash(
                    text: $text,
                    heading: $heading,
                    duration: $duration,
                    variant: $variant,
                    position: $position,
                    link: $link,
                    action: $action,
                );

                /** @var RedirectResponse $this */
                return $this;
            },
        );
    }
}
