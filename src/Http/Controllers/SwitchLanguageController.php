<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher\Http\Controllers;

use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Larawell\FilamentLanguageSwitcher\LanguageSwitcherPlugin;
use Larawell\Language\Rules\EnabledLanguage;

/**
 * Stores the language chosen in the switcher and returns to the page it was chosen on.
 * An empty choice forgets it, so the language of the browser applies again.
 */
final class SwitchLanguageController
{
    /** One year: the choice is a preference of the browser, like its own language setting. */
    private const int COOKIE_MINUTES = 60 * 24 * 365;

    public function __invoke(Request $request): RedirectResponse
    {
        // Present: a request without the field (a robot, an old form) says nothing, so it changes nothing.
        /** @var array{language: ?string} $data */
        $data = $request->validate(['language' => ['present', 'nullable', 'string', new EnabledLanguage]]);
        $cookie = LanguageSwitcherPlugin::current()->getCookieName();

        Cookie::queue($data['language'] === null
            ? Cookie::forget($cookie)
            : Cookie::make($cookie, $data['language'], self::COOKIE_MINUTES));

        return redirect()->to($this->previousUrlOnThisHost($request));
    }

    /**
     * Back to the page with the switcher, but never to another host (the referer can be forged).
     */
    private function previousUrlOnThisHost(Request $request): string
    {
        $previous = url()->previous();

        if (parse_url($previous, PHP_URL_HOST) === $request->getHost()) {
            return $previous;
        }

        $panel = Filament::getCurrentOrDefaultPanel();
        $home = $panel?->auth()->check() ? $panel->getUrl() : $panel?->getLoginUrl();

        return $home ?? url('/');
    }
}
