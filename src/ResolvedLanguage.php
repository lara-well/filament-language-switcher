<?php

declare(strict_types=1);

namespace Larawell\FilamentLanguageSwitcher;

/**
 * What the middleware decided for one request.
 */
final readonly class ResolvedLanguage
{
    /**
     * @param  string  $id  language in use, e.g. "sk-SK"
     * @param  string  $browserId  enabled language that best matches the browser (or the fallback)
     * @param  bool  $chosen  true when the language comes from the switcher, not from the browser
     */
    public function __construct(
        public string $id,
        public string $browserId,
        public bool $chosen,
    ) {}
}
