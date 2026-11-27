<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Larawell\FilamentLanguageSwitcher\Providers\LanguageSwitcherServiceProvider;
use Larawell\FilamentLanguageSwitcher\Tests\Fixtures\AdminPanelProvider;
use Larawell\FilamentLanguageSwitcher\Tests\Fixtures\PlainPanelProvider;
use Larawell\FilamentLanguageSwitcher\Tests\Fixtures\User;
use Larawell\Language\Languages;
use Larawell\Language\Providers\LanguageServiceProvider;
use Larawell\LanguageFilament\Providers\LanguageFilamentServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Model::shouldBeStrict();

        // Slovak first, as an application would order them in the language administration.
        app(Languages::class)->setEnabled(['sk-SK', 'en-US']);
    }

    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            LanguageServiceProvider::class,
            LanguageFilamentServiceProvider::class,
            LanguageSwitcherServiceProvider::class,
            AdminPanelProvider::class,
            PlainPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.locale', 'en');
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function ($table): void {
            $table->ulid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function signIn(): void
    {
        $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']));
    }
}
