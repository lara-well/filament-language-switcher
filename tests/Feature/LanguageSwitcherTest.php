<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Larawell\FilamentLanguageSwitcher\Http\Middleware\SetLanguage;
use Larawell\FilamentLanguageSwitcher\LanguageSwitcher;
use Larawell\FilamentLanguageSwitcher\LanguageSwitcherPlugin;
use Larawell\FilamentLanguageSwitcher\ResolvedLanguage;
use Larawell\Language\Languages;

/** Filament renders the attributes of <html> on separate lines. */
function htmlLang(string $lang): string
{
    return "<html\n    lang=\"{$lang}\"";
}

const LOGIN = '/admin/login';
const SWITCH_URL = '/admin/language-switcher';

describe('language of the page', function (): void {
    it('follows the language of the browser', function (): void {
        $this->withHeader('Accept-Language', 'sk-SK,sk;q=0.9,en;q=0.8')
            ->get(LOGIN)
            ->assertOk()
            ->assertSee(htmlLang('sk'), false);
    });

    it('uses the fallback language when the browser asks for a language that is not enabled', function (): void {
        $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
            ->get(LOGIN)
            ->assertOk()
            ->assertSee(htmlLang('en'), false);
    });

    it('uses the first enabled language when the fallback is not enabled', function (): void {
        app(Languages::class)->setEnabled(['sk-SK', 'cs-CZ']);

        $this->withHeader('Accept-Language', 'de-DE')
            ->get(LOGIN)
            ->assertSee(htmlLang('sk'), false);
    });

    it('prefers the language chosen in the switcher over the browser', function (): void {
        $this->withHeader('Accept-Language', 'sk')
            ->withUnencryptedCookie(LanguageSwitcherPlugin::COOKIE, 'en-US')
            ->get(LOGIN)
            ->assertSee(htmlLang('en'), false);
    });

    it('ignores a cookie with a language that is not enabled', function (): void {
        $this->withHeader('Accept-Language', 'sk')
            ->withUnencryptedCookie(LanguageSwitcherPlugin::COOKIE, '../../etc')
            ->get(LOGIN)
            ->assertSee(htmlLang('sk'), false);
    });

    it('leaves the application locale alone while no language is enabled', function (): void {
        app(Languages::class)->setEnabled([]);

        $this->withHeader('Accept-Language', 'sk')
            ->get(LOGIN)
            ->assertOk()
            ->assertSee(htmlLang('en'), false)
            ->assertDontSee('fi-language-switcher', false);
    });

    it('tells the application which language the request uses', function (): void {
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $request = Request::create('/admin/login', server: ['HTTP_ACCEPT_LANGUAGE' => 'sk']);
        $request->cookies->set(LanguageSwitcherPlugin::COOKIE, 'en-US');

        app(SetLanguage::class)->handle($request, static fn (): Response => new Response);

        expect((new LanguageSwitcher(app(Languages::class), $request, view()))->languageId())->toBe('en-US')
            ->and($request->attributes->get(ResolvedLanguage::class))
            ->toMatchObject(['id' => 'en-US', 'browserId' => 'sk-SK', 'chosen' => true])
            ->and(app()->getLocale())->toBe('en');
    });
});

describe('chip on the sign-in pages', function (): void {
    it('opens a list with the browser language and every enabled language', function (): void {
        $this->withHeader('Accept-Language', 'sk')
            ->get(LOGIN)
            ->assertSee('fi-language-switcher-simple', false)
            ->assertSee('aria-label="Jazyk: Slovenčina. Zmeniť"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            // The browser language first, then each language by its own name with the Slovak name below.
            ->assertSeeInOrder(['Podľa prehliadača', 'teraz slovenčina', 'Slovenčina', 'English', 'angličtina'])
            ->assertSee('<bdi lang="en">English</bdi>', false)
            ->assertSee('aria-current="true"', false);
    });

    it('marks the chosen language instead of the browser language', function (): void {
        $response = $this->withHeader('Accept-Language', 'sk')
            ->withUnencryptedCookie(LanguageSwitcherPlugin::COOKIE, 'en-US')
            ->get(LOGIN)
            ->assertSee('aria-label="Language: English. Change"', false);

        expect(substr_count($response->getContent(), 'aria-current="true"'))->toBe(1);
        expect($response->getContent())->toMatch('/value="en-US" class="fi-language-switcher-row"\\s+aria-current="true"/');
    });

    it('shows full native names when two variants of one language are enabled', function (): void {
        app(Languages::class)->setEnabled(['en-US', 'en-GB']);

        $this->withHeader('Accept-Language', 'en-GB')
            ->get(LOGIN)
            ->assertSee('English (United States)')
            ->assertSee('English (United Kingdom)');
    });

    it('is not rendered with a single enabled language', function (): void {
        app(Languages::class)->setEnabled(['sk-SK']);

        $this->get(LOGIN)->assertOk()->assertDontSee('fi-language-switcher', false);
    });

    it('can be switched off', function (): void {
        LanguageSwitcherPlugin::current()->onSimplePages(false);

        $this->get(LOGIN)->assertOk()->assertDontSee('fi-language-switcher', false);
    });

    it('does not appear in a panel without the plugin', function (): void {
        $this->withHeader('Accept-Language', 'sk')
            ->get('/plain/login')
            ->assertOk()
            ->assertSee(htmlLang('en'), false)
            ->assertDontSee('fi-language-switcher', false);
    });
});

describe('button on the signed-in pages', function (): void {
    it('offers the same list as a dropdown in the top bar', function (): void {
        $this->signIn();

        $this->withHeader('Accept-Language', 'sk')
            ->get('/admin')
            ->assertOk()
            ->assertSee('fi-language-switcher-topbar', false)
            ->assertDontSee('fi-language-switcher-simple', false)
            ->assertSeeInOrder(['Podľa prehliadača', 'teraz slovenčina', 'Slovenčina', 'English', 'angličtina'])
            ->assertSee('name="language" value="en-US"', false)
            ->assertSee('action="http://localhost/admin/language-switcher"', false);
    });

    it('shows the short code of the current language next to the globe', function (): void {
        $this->signIn();

        $this->withHeader('Accept-Language', 'sk')
            ->get('/admin')
            ->assertSee('<span class="fi-language-switcher-code">SK</span>', false)
            ->assertSee('aria-label="SK, Slovenčina. Zmeniť jazyk"', false);
    });

    it('adds the region to the code when two variants of one language are enabled', function (): void {
        app(Languages::class)->setEnabled(['en-US', 'en-GB']);
        $this->signIn();

        $this->withHeader('Accept-Language', 'en-GB')
            ->get('/admin')
            ->assertSee('<span class="fi-language-switcher-code">EN-GB</span>', false);
    });

    it('can be switched off', function (): void {
        LanguageSwitcherPlugin::current()->inTopbar(false);
        $this->signIn();

        $this->get('/admin')->assertOk()->assertDontSee('fi-language-switcher', false);
    });
});

describe('switching', function (): void {
    it('remembers the chosen language in a plain cookie and returns to the page', function (): void {
        $this->from(LOGIN)
            ->post(SWITCH_URL, ['language' => 'en-US'])
            ->assertRedirect(LOGIN)
            ->assertPlainCookie(LanguageSwitcherPlugin::COOKIE, 'en-US');
    });

    it('forgets the choice when the browser language is picked', function (): void {
        $this->withUnencryptedCookie(LanguageSwitcherPlugin::COOKIE, 'en-US')
            ->from(LOGIN)
            ->post(SWITCH_URL, ['language' => ''])
            ->assertRedirect(LOGIN)
            ->assertCookieExpired(LanguageSwitcherPlugin::COOKIE);
    });

    it('rejects a language that is not enabled', function (): void {
        $this->from(LOGIN)
            ->post(SWITCH_URL, ['language' => 'cs-CZ'])
            ->assertRedirect(LOGIN)
            ->assertSessionHasErrors('language')
            ->assertCookieMissing(LanguageSwitcherPlugin::COOKIE);
    });

    it('refuses a request that names no language and keeps the choice', function (): void {
        $this->withUnencryptedCookie(LanguageSwitcherPlugin::COOKIE, 'en-US')
            ->from(LOGIN)
            ->post(SWITCH_URL)
            ->assertRedirect(LOGIN)
            ->assertSessionHasErrors('language')
            ->assertCookieMissing(LanguageSwitcherPlugin::COOKIE);
    });

    it('never redirects to another host', function (): void {
        $this->from('https://evil.example/login')
            ->post(SWITCH_URL, ['language' => 'en-US'])
            ->assertRedirect('http://localhost/admin/login');
    });

    it('returns a signed-in user to the panel when the previous page is unknown', function (): void {
        $this->signIn();

        $this->from('https://evil.example/')
            ->post(SWITCH_URL, ['language' => 'en-US'])
            ->assertRedirect('http://localhost/admin');
    });

    it('works for a signed-in user from the top bar', function (): void {
        $this->signIn();

        $this->from('/admin')
            ->post(SWITCH_URL, ['language' => 'en-US'])
            ->assertRedirect('/admin')
            ->assertPlainCookie(LanguageSwitcherPlugin::COOKIE, 'en-US');
    });
});

describe('plugin options', function (): void {
    it('maps a language to the Laravel locale with a callback', function (): void {
        $plugin = LanguageSwitcherPlugin::make()->localeUsing(static fn (string $id): string => str_replace('-', '_', $id));

        expect($plugin->localeFor('pt-BR'))->toBe('pt_BR')
            ->and(LanguageSwitcherPlugin::make()->localeFor('pt-BR'))->toBe('pt');
    });
});
