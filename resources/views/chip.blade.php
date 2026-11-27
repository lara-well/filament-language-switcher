{{-- Language chip under the card of the sign-in pages, see Larawell\FilamentLanguageSwitcher\LanguageSwitcher.
     Styles: resources/css/language-switcher.css (.fi-language-switcher*). --}}
{{-- x-data: the layout is outside any Livewire component, so Alpine needs a root for the modal trigger. --}}
<div class="fi-language-switcher fi-language-switcher-simple" x-data>

    <x-filament::modal
        id="fi-language-switcher"
        width="md"
        :heading="__('filament-language-switcher::switcher.title')"
        :description="__('filament-language-switcher::switcher.lead')"
    >
        <x-slot name="trigger">
            <button
                type="button"
                class="fi-language-switcher-chip"
                aria-haspopup="dialog"
                aria-label="{{ __('filament-language-switcher::switcher.change', ['language' => $currentLabel]) }}"
            >
                <x-filament::icon icon="heroicon-m-globe-alt" class="fi-language-switcher-icon" />
                <span lang="{{ $currentLang }}">{{ $currentLabel }}</span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="fi-language-switcher-caret" />
            </button>
        </x-slot>

        <form method="post" action="{{ $action }}">
            @csrf
            <ul class="fi-language-switcher-list" aria-label="{{ __('filament-language-switcher::switcher.title') }}">
                <li>
                    <button type="submit" name="language" value="" class="fi-language-switcher-row" @if (! $chosen) aria-current="true" @endif>
                        <span class="fi-language-switcher-name">
                            <span>{{ __('filament-language-switcher::switcher.browser') }}</span>
                            @if ($browserLabel !== '')
                                <small>{{ __('filament-language-switcher::switcher.browser_now', ['language' => $browserLabel]) }}</small>
                            @endif
                        </span>
                        @if (! $chosen)
                            <x-filament::icon icon="heroicon-m-check" class="fi-language-switcher-tick" />
                        @endif
                    </button>
                </li>
                @foreach ($options as $option)
                    <li>
                        <button type="submit" name="language" value="{{ $option['id'] }}" class="fi-language-switcher-row" @if ($option['selected']) aria-current="true" @endif>
                            <span class="fi-language-switcher-name">
                                <bdi lang="{{ $option['lang'] }}">{{ $option['label'] }}</bdi>
                                @if ($option['translated'])
                                    <small>{{ $option['translated'] }}</small>
                                @endif
                            </span>
                            @if ($option['selected'])
                                <x-filament::icon icon="heroicon-m-check" class="fi-language-switcher-tick" />
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </form>
    </x-filament::modal>
</div>
