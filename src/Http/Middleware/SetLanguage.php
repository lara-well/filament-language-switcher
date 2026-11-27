<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Larawell\FilamentLanguageSwitcher\LanguageSwitcherPlugin;
use Larawell\FilamentLanguageSwitcher\ResolvedLanguage;
use Larawell\Language\Languages;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the language of a panel request:
 *
 * 1. the language chosen in the switcher (cookie, a preference of this browser),
 * 2. the enabled language that best matches the browser (Accept-Language),
 * 3. the fallback language of the plugin, else the first enabled language.
 *
 * The result is kept on the request (attribute ResolvedLanguage::class) for the switcher. The
 * plugin registers this middleware as persistent, so Livewire requests of the page use it too.
 * While no language is enabled the application locale stays untouched.
 */
final class SetLanguage
{
    public function __construct(private readonly Languages $languages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $plugin = LanguageSwitcherPlugin::current();
        $fallback = $this->fallback($plugin);

        if ($fallback === null) {
            return $next($request);
        }

        $cookie = $request->cookie($plugin->getCookieName());
        $chosen = is_string($cookie) && $this->languages->isEnabled($cookie);
        $browserId = $this->languages->match((string) $request->header('Accept-Language', ''), $fallback) ?? $fallback;
        $resolved = new ResolvedLanguage($chosen ? $cookie : $browserId, $browserId, $chosen);

        app()->setLocale($plugin->localeFor($resolved->id));
        $request->attributes->set(ResolvedLanguage::class, $resolved);

        return $next($request);
    }

    /**
     * The configured fallback when it is enabled, else the first enabled language, else none.
     */
    private function fallback(LanguageSwitcherPlugin $plugin): ?string
    {
        $fallback = $plugin->getFallbackLanguage();

        if ($fallback !== null && $this->languages->isEnabled($fallback)) {
            return $fallback;
        }

        return $this->languages->enabledIds()[0] ?? null;
    }
}
