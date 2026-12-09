<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\ProcessScheduledJournals::class,
                \App\Console\Commands\ExecuteYearEndClosingCommand::class,
            ]);
        }

        // Auto-migrate is intentionally removed because it severely impacts performance if run on every HTTP request.
        // Migrations should only be run during deployment or via CLI.

        \Illuminate\Support\Facades\Blade::anonymousComponentPath(
            resource_path('views/filament/pages/pos/components'),
            'pos-page'
        );

        // Standardisasi Toast Notification untuk seluruh Modal CRUD Backoffice Filament
        \Filament\Actions\CreateAction::configureUsing(
            fn (\Filament\Actions\CreateAction $action) => $action->successNotificationTitle('Data berhasil disimpan.')
        );
        \Filament\Actions\EditAction::configureUsing(
            fn (\Filament\Actions\EditAction $action) => $action->successNotificationTitle('Perubahan berhasil disimpan.')
        );
        \Filament\Actions\DeleteAction::configureUsing(
            fn (\Filament\Actions\DeleteAction $action) => $action->successNotificationTitle('Data berhasil dihapus.')
        );

        \Filament\Forms\Components\TextInput::macro('rupiah', function (
            string|bool|null $prefix = 'Rp',
            int $precision = 0,
            bool|\Closure $condition = true,
        ) {
            /** @var \Filament\Forms\Components\TextInput $this */
            $component = $this;

            $isActive = static fn (\Filament\Forms\Components\TextInput $field): bool => (bool) $field->evaluate($condition);

            if ($prefix !== false && $prefix !== null) {
                $component->prefix(static fn (\Filament\Forms\Components\TextInput $field): ?string => $isActive($field) ? $prefix : null);
            }

            $component->type('text');
            $component->inputMode(static fn (\Filament\Forms\Components\TextInput $field): string => $isActive($field) ? 'numeric' : 'decimal');

            $component->mask(static function (\Filament\Forms\Components\TextInput $field) use ($precision, $isActive): ?\Filament\Support\RawJs {
                if (! $isActive($field)) {
                    return null;
                }

                return \Filament\Support\RawJs::make("\$money(\$input, ',', '.', {$precision})");
            });

            $component->stateCast(static fn (\Filament\Forms\Components\TextInput $field): \App\Filament\StateCasts\RupiahStateCast => new \App\Filament\StateCasts\RupiahStateCast(
                precision: $precision,
                isEnabled: static fn (): bool => $isActive($field),
            ));

            $component->mutateStateForValidationUsing(static function ($state, \Filament\Forms\Components\TextInput $field) use ($precision, $isActive) {
                if ($state === null || $state === '') {
                    return null;
                }

                if (! $isActive($field)) {
                    return is_numeric($state) ? (float) $state : \App\Helpers\FormatHelper::parseRupiah($state);
                }

                return \App\Helpers\FormatHelper::parseNullableRupiah($state, $precision);
            });

            $component->rule('numeric', static fn (\Filament\Forms\Components\TextInput $field): bool => ! $isActive($field) || $precision === 0);

            $component->dehydrateStateUsing(static function ($state, \Filament\Forms\Components\TextInput $field) use ($precision, $isActive) {
                if ($state === null || $state === '') {
                    return null;
                }

                if (! $isActive($field)) {
                    $parsed = \App\Helpers\FormatHelper::parseRupiah($state);

                    return is_numeric($state) ? (float) $state : $parsed;
                }

                return \App\Helpers\FormatHelper::parseNullableRupiah($state, $precision);
            });

            return $component;
        });
    }
}
