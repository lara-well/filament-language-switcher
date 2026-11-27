<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher\Providers;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LanguageSwitcherServiceProvider extends PackageServiceProvider
{
    public const string ASSET_PACKAGE = 'lara-well/filament-language-switcher';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-language-switcher')
            ->hasTranslations()
            ->hasViews();
    }

    public function packageBooted(): void
    {
        // Published to public/css by `php artisan filament:assets` (part of `filament:upgrade`).
        FilamentAsset::register([
            Css::make('language-switcher', __DIR__.'/../../resources/css/language-switcher.css'),
        ], self::ASSET_PACKAGE);
    }
}
