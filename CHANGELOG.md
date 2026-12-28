# Changelog

## Unreleased

- A request to the switcher without the field `language` is refused as invalid; it ended with a server error.
- The top bar shows the short code of the current language next to the globe (`SK`; `EN-GB` when two variants of a language are enabled).
- The service provider moved to `Larawell\FilamentLanguageSwitcher\Providers\LanguageSwitcherServiceProvider` (package discovery finds it; update a manual registration).

## v0.1.0

- Initial release: `LanguageSwitcherPlugin` with the chip on the sign-in pages, the globe button in the top bar, the `SetLanguage` middleware and the cookie that remembers the choice.
