<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;
use Larawell\FilamentLanguageSwitcher\Http\Controllers\SwitchLanguageController;
use Larawell\FilamentLanguageSwitcher\Http\Middleware\SetLanguage;
use Locale;

/**
 * Adds the language switcher to a Filament panel:
 *
 * - a chip under the card of the sign-in pages (simple layout) that opens the list of languages,
 * - a globe button in the top bar of the signed-in pages with the same list as a dropdown,
 * - the middleware that sets the language and the route that stores the choice in a cookie.
 *
 * The languages are the enabled rows of lara-well/language (managed by lara-well/language-filament).
 */
final class LanguageSwitcherPlugin implements Plugin
{
    public const string ID = 'lara-well-language-switcher';

    public const string COOKIE = 'language';

    public const string ROUTE = 'language-switcher.switch';

    private ?string $fallbackLanguage = null;

    private string $cookieName = self::COOKIE;

    private bool $onSimplePages = true;

    private bool $inTopbar = true;

    private string $topbarRenderHook = PanelsRenderHook::USER_MENU_BEFORE;

    private ?Closure $localeUsing = null;

    public static function make(): static
    {
        return app(self::class);
    }

    /** The instance registered in the current panel, or a default one outside a panel. */
    public static function current(): self
    {
        $plugin = filament()->hasPlugin(self::ID) ? filament()->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : new self;
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        // The cookie holds a language id that is checked against the enabled languages on every
        // request, so it needs no encryption; plain, it is readable wherever the middleware runs.
        EncryptCookies::except($this->cookieName);

        $panel
            ->middleware([SetLanguage::class], isPersistent: true)
            ->routes(static function (): void {
                Route::post('language-switcher', SwitchLanguageController::class)
                    ->middleware('throttle:30,1')
                    ->name(self::ROUTE);
            })
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_END,
                fn (): View|string => $this->onSimplePages ? app(LanguageSwitcher::class)->chip() : '',
            )
            ->renderHook(
                $this->topbarRenderHook,
                fn (): View|string => $this->inTopbar ? app(LanguageSwitcher::class)->dropdown() : '',
            );
    }

    public function boot(Panel $panel): void {}

    /**
     * Language for a browser that asks for none of the enabled languages, e.g. "en-US".
     * Without it (or when it is not enabled) the first enabled language is used.
     */
    public function fallbackLanguage(?string $languageId): static
    {
        $this->fallbackLanguage = $languageId;

        return $this;
    }

    /** Name of the cookie that remembers the choice. Set it before the plugin is added to the panel. */
    public function cookieName(string $name): static
    {
        $this->cookieName = $name;

        return $this;
    }

    /** Show the chip under the card of the sign-in pages (default: yes). */
    public function onSimplePages(bool $condition = true): static
    {
        $this->onSimplePages = $condition;

        return $this;
    }

    /** Show the globe button in the top bar of the signed-in pages (default: yes). */
    public function inTopbar(bool $condition = true): static
    {
        $this->inTopbar = $condition;

        return $this;
    }

    /**
     * Render hook of the button on signed-in pages (default: before the user menu).
     * Set it before the plugin is added to the panel.
     */
    public function topbarRenderHook(string $hook): static
    {
        $this->topbarRenderHook = $hook;

        return $this;
    }

    /**
     * How a language id becomes the Laravel locale. The default takes the language without the
     * region ("sk-SK" gives "sk"); pass a callback when the lang folders carry the region.
     *
     * @param  Closure(string): string  $callback
     */
    public function localeUsing(Closure $callback): static
    {
        $this->localeUsing = $callback;

        return $this;
    }

    public function getFallbackLanguage(): ?string
    {
        return $this->fallbackLanguage;
    }

    public function getCookieName(): string
    {
        return $this->cookieName;
    }

    public function localeFor(string $languageId): string
    {
        if ($this->localeUsing !== null) {
            return ($this->localeUsing)($languageId);
        }

        return Locale::getPrimaryLanguage($languageId) ?: (string) config('app.fallback_locale');
    }
}
