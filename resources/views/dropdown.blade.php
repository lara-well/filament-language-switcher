{{-- Globe with the short code of the language ("SK") in the top bar of the signed-in pages, see
     Larawell\FilamentLanguageSwitcher\LanguageSwitcher. Each row is its own POST form (dropdown item
     with tag="form"), so it works without JavaScript handlers. --}}
<div class="fi-language-switcher fi-language-switcher-topbar">
    <x-filament::dropdown placement="bottom-end" teleport>
        <x-slot name="trigger">
            {{-- The accessible name starts with the visible code, so voice control finds the button by it. --}}
            <button
                type="button"
                class="fi-language-switcher-chip"
                aria-haspopup="menu"
                aria-label="{{ __('filament-language-switcher::switcher.change_code', ['code' => $currentCode, 'language' => $currentLabel]) }}"
                x-tooltip="{ content: @js(__('filament-language-switcher::switcher.title')), theme: $store.theme }"
            >
                <x-filament::icon icon="heroicon-o-globe-alt" class="fi-language-switcher-icon" />
                <span class="fi-language-switcher-code">{{ $currentCode }}</span>
            </button>
        </x-slot>

        <x-filament::dropdown.header icon="heroicon-m-globe-alt">
            {{ __('filament-language-switcher::switcher.title') }}
        </x-filament::dropdown.header>

        <x-filament::dropdown.list>
            <x-filament::dropdown.list.item
                tag="form"
                method="post"
                :action="$action"
                name="language"
                value=""
                :color="$chosen ? 'gray' : 'primary'"
                :aria-current="$chosen ? null : 'true'"
            >
                <span class="fi-language-switcher-name">
                    <span>{{ __('filament-language-switcher::switcher.browser') }}</span>
                    @if ($browserLabel !== '')
                        <small>{{ __('filament-language-switcher::switcher.browser_now', ['language' => $browserLabel]) }}</small>
                    @endif
                </span>
                @if (! $chosen)
                    <x-slot name="badge">
                        <x-filament::icon icon="heroicon-m-check" class="fi-language-switcher-tick" />
                    </x-slot>
                @endif
            </x-filament::dropdown.list.item>

            @foreach ($options as $option)
                <x-filament::dropdown.list.item
                    tag="form"
                    method="post"
                    :action="$action"
                    name="language"
                    :value="$option['id']"
                    :color="$option['selected'] ? 'primary' : 'gray'"
                    :aria-current="$option['selected'] ? 'true' : null"
                >
                    <span class="fi-language-switcher-name">
                        <bdi lang="{{ $option['lang'] }}">{{ $option['label'] }}</bdi>
                        @if ($option['translated'])
                            <small>{{ $option['translated'] }}</small>
                        @endif
                    </span>
                    @if ($option['selected'])
                        <x-slot name="badge">
                            <x-filament::icon icon="heroicon-m-check" class="fi-language-switcher-tick" />
                        </x-slot>
                    @endif
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
