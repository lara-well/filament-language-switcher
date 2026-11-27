# AGENTS.md: lara-well/filament-language-switcher

- Namespace `Larawell\FilamentLanguageSwitcher\`, PHP ^8.5, Filament ^5.0, Pest + Orchestra Testbench (SQLite in memory). The languages belong to `lara-well/language`; this package has no migrations and no models.
- One source of truth for the language of a panel request: `Http\Middleware\SetLanguage` (cookie, then browser, then fallback). It stores a `ResolvedLanguage` on the request; `LanguageSwitcher` only reads it.
- The cookie is plain (excluded from encryption) and holds a language id. Never trust it: it is used only when `Languages::isEnabled()` accepts it. Do not store anything else in it.
- The choice is a preference of the browser. Do not write it to the user account here; an application that has a profile language resolves it in its own middleware.
- Two faces, one list: `resources/views/chip.blade.php` (sign-in pages, dialog) and `resources/views/dropdown.blade.php` (top bar). Keep their rows in sync: "Same as the browser" first, then every enabled language by its own name. No flags.
- Use Filament's own components (`x-filament::modal`, `x-filament::dropdown`, `x-filament::icon`); the trigger of both faces is the same chip (`.fi-language-switcher-chip`: globe + text), in the top bar with the short code of the language (`SK`, `EN-GB` when two variants are enabled). Its accessible name starts with the visible text. Style only through `resources/css/language-switcher.css` with Filament's colour variables (no Tailwind classes: views in `vendor/` are not scanned).
- Switching stays a CSRF-protected `POST` that redirects only to the same host.
- No hardcoded text: `filament-language-switcher::switcher.*` (English keys, `en` + `sk`, Slovak formal address).
- Read `vendor/filament/` when unsure about a Filament 5 API; do not guess.
- Before finishing run `composer test`, `composer analyse`, `composer format`.
- The service provider lives in `src/Providers/` (namespace `…\Providers`), like in every lara-well package.

## Repository and development
The package has its own repository, `https://github.com/lara-well/filament-language-switcher`. Locally it sits in a `lara-well/` folder next to the applications that use it; they link `../lara-well/*` with a Composer path repository (symlink), and their CI clones the public repositories their `composer.lock` takes from that folder.

Run the checks here after `composer install` (the path repository `../*` finds the sibling lara-well packages): `composer test`, `composer analyse`, `composer format`. An application that links the package may run the suite on its own autoloader instead, so the folder needs no `vendor`.

Keep `version` in `composer.json` equal to the newest tag (`0.1.0` and `v0.1.0`): a path repository reads the version from the file, Packagist checks it against the tag. Raise both together with the changelog.
