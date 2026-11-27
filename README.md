# lara-well/filament-language-switcher

Language switcher for Filament 5 panels. It offers the languages enabled in [`lara-well/language`](https://github.com/lara-well/language) (managed with [`lara-well/language-filament`](https://github.com/lara-well/language-filament)):

- **Sign-in pages** (login, password reset, two-factor setup): a chip under the card that opens the list of languages in a dialog.
- **Signed-in pages**: a globe with the short code of the current language (`SK`) in the top bar that opens the same list as a dropdown.
- The first row is always **Same as the browser**. Every language is listed by its own name, with its name in the current language below. No flags: a flag is a country, not a language.

The choice is a preference of the browser: it is stored in a cookie for one year, so the same person can use another language in another browser and both keep working. Nothing is written to the user account.

## Installation

```bash
composer require lara-well/filament-language-switcher
php artisan filament:assets
```

Requires PHP 8.5, Filament 5 and `lara-well/language-filament` (with the migrations of `lara-well/language` run and at least two languages enabled; with fewer the switcher is not shown).

## Register the plugin

```php
use Larawell\FilamentLanguageSwitcher\LanguageSwitcherPlugin;

$panel->plugin(LanguageSwitcherPlugin::make());
```

The plugin adds its middleware (persistent, so Livewire requests use it too), the route `POST /{panel path}/language-switcher` and the two render hooks. It can stand anywhere in the panel configuration.

Options, all optional:

```php
LanguageSwitcherPlugin::make()
    ->fallbackLanguage('en-US')          // browser asks for no enabled language; default: the first enabled one
    ->cookieName('language')             // default "language"
    ->onSimplePages(false)               // no chip on the sign-in pages
    ->inTopbar(false)                    // no switcher on the signed-in pages
    ->topbarRenderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER) // default: before the user menu
    ->localeUsing(fn (string $languageId): string => str_replace('-', '_', $languageId));
```

## How the language is chosen

1. The language picked in the switcher (cookie), when it is still enabled.
2. The enabled language that best matches the browser (`Accept-Language`: full tag first, then the language without the region).
3. `fallbackLanguage()`, else the first enabled language.

The Laravel locale is the language without the region (`sk-SK` gives `sk`); change it with `localeUsing()` when your `lang` folders carry the region. While no language is enabled the application locale stays untouched.

The language of the current request is available to the application:

```php
app(\Larawell\FilamentLanguageSwitcher\LanguageSwitcher::class)->languageId(); // "sk-SK" or null
```

## Security notes

- The cookie holds only a language id. It is excluded from cookie encryption, because every request checks it against the enabled languages; anything else is ignored.
- Switching is a `POST` with CSRF protection and a rate limit (30 per minute). After switching the browser returns to the previous page only when it is on the same host.

## Styling

The stylesheet uses Filament's colour variables, so it follows the panel theme in light and dark mode. Classes start with `fi-language-switcher`.

## Testing

```bash
composer test && composer analyse && composer format
```
