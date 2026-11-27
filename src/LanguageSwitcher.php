<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher;

use Filament\Facades\Filament;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Larawell\Language\Languages;
use Larawell\Language\Models\Language;
use Locale;

/**
 * Builds the two faces of the switcher. Both offer "Same as the browser" and every enabled
 * language by its own name, with its name in the current language below. No flags: a flag is a
 * country, not a language.
 */
final class LanguageSwitcher
{
    public function __construct(
        private readonly Languages $languages,
        private readonly Request $request,
        private readonly ViewFactory $views,
    ) {}

    /** Language of the current request (e.g. "sk-SK"), null outside a panel with the plugin. */
    public function languageId(): ?string
    {
        return $this->resolved()?->id;
    }

    /** Chip under the card of the sign-in pages; it opens the list in a dialog. */
    public function chip(): View|string
    {
        $data = $this->data();

        return $data === null ? '' : $this->views->make('filament-language-switcher::chip', $data);
    }

    /** Globe with the short code of the language ("SK") for the top bar; it opens the list as a dropdown. */
    public function dropdown(): View|string
    {
        $data = $this->data();

        return $data === null ? '' : $this->views->make('filament-language-switcher::dropdown', $data);
    }

    /**
     * What both views show. Null while there is nothing to choose from (fewer than two enabled
     * languages) or the middleware did not run for this request.
     *
     * @return array<string, mixed>|null
     */
    private function data(): ?array
    {
        $resolved = $this->resolved();
        $languages = $this->languages->enabled();

        if ($resolved === null || $languages->count() < 2) {
            return null;
        }

        $displayLanguage = app()->getLocale();
        $variants = $languages->countBy(static fn (Language $language): string => self::primary($language->id));

        $options = $languages->map(fn (Language $language): array => [
            'id' => $language->id,
            'lang' => self::primary($language->id),
            // "English" is enough until two English variants are enabled; then the full native names.
            'label' => $variants[self::primary($language->id)] > 1
                ? $language->native_name
                : $this->name($language->id, $language->id, $language->native_name),
            // The name in the current language helps who cannot read the script.
            'translated' => self::primary($language->id) === self::primary($displayLanguage)
                ? null
                : $this->name($language->id, $displayLanguage, $language->native_name, capitalise: false),
            'selected' => $resolved->chosen && $language->id === $resolved->id,
        ])->values()->all();

        $current = collect($options)->firstWhere('id', $resolved->id);

        return [
            'action' => route('filament.'.Filament::getCurrentOrDefaultPanel()?->getId().'.'.LanguageSwitcherPlugin::ROUTE),
            'currentLabel' => $current['label'] ?? $resolved->id,
            'currentCode' => self::code($resolved->id, $variants->get(self::primary($resolved->id), 1)),
            'currentLang' => self::primary($resolved->id),
            'chosen' => $resolved->chosen,
            'browserLabel' => $this->name($resolved->browserId, $displayLanguage, '', capitalise: false),
            'options' => $options,
        ];
    }

    private function resolved(): ?ResolvedLanguage
    {
        $resolved = $this->request->attributes->get(ResolvedLanguage::class);

        return $resolved instanceof ResolvedLanguage ? $resolved : null;
    }

    private static function primary(string $languageId): string
    {
        return (string) Locale::getPrimaryLanguage($languageId);
    }

    /**
     * Short code shown next to the globe in the top bar: "SK". The region joins in ("EN-GB") once
     * several variants of the language are enabled, otherwise two rows would share one code.
     */
    private static function code(string $languageId, int $variants): string
    {
        return Str::upper($variants > 1 ? $languageId : self::primary($languageId));
    }

    /**
     * Name of the language without the region in the given display language.
     */
    private function name(string $languageId, string $displayLanguage, string $fallback, bool $capitalise = true): string
    {
        $name = Locale::getDisplayLanguage($languageId, $displayLanguage);

        if (! is_string($name) || $name === $languageId) {
            return $fallback;
        }

        return $capitalise ? Str::ucfirst($name) : $name;
    }
}
