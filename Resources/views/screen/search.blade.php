{{-- One search box with the filters in it, and the menu for the order and density of the list. Ticked tickets put their own bar in this place. --}}
@php use Modules\MasterInbox\Screen\Icons; $filtered = $params['filters'] ?? []; @endphp
<div class="mi-bar mi-find-bar">
    <button type="button" class="mi-ib mi-side-open" data-mi-side aria-controls="mi-side" title="{{ __('Show folders') }}" aria-label="{{ __('Show folders') }}">{!! Icons::svg('menu') !!}</button>
    @if ($bulk)
        <input type="checkbox" class="mi-all" data-mi-all title="{{ __('Select every ticket on this page') }}" aria-label="{{ __('Select every ticket on this page') }}">
    @endif
    <form method="get" action="{{ route('master_inbox.index') }}" class="mi-toolbar mi-find" role="search">
        @foreach (['status', 'mailbox', 'sort', 'direction', 'view_as'] as $key)
            @if (isset($params[$key]))
                <input type="hidden" name="{{ $key }}" value="{{ $params[$key] }}">
            @endif
        @endforeach
        <button class="mi-ib" title="{{ __('Search') }}" aria-label="{{ __('Search') }}">{!! Icons::svg('search') !!}</button>
        <label class="sr-only" for="mi-search">{{ __('Search conversations') }}</label>
        <input class="form-control" type="search" id="mi-search" name="q" maxlength="200" value="{{ $params['q'] ?? '' }}" placeholder="{{ __('Search in :folder', ['folder' => $folder]) }}">
        <kbd aria-hidden="true">/</kbd>
        @if ($extensions['filters'])
            <button type="button" class="mi-ib" popovertarget="mi-filters" title="{{ __('Filters') }}" aria-label="{{ __('Filters') }}">{!! Icons::svg('list-filter') !!}@if ($filtered)<span class="mi-number">{{ count($filtered) }}</span>@endif</button>
            <div class="mi-menu mi-filters" id="mi-filters" popover aria-label="{{ __('Filters') }}">
                <div class="mi-fields">
                    @include('masterinbox::screen.filters')
                </div>
                <button class="btn btn-primary btn-sm">{{ __('Apply filters') }}</button>
            </div>
        @endif
    </form>
    <button type="button" class="mi-ib" popovertarget="mi-list-menu" title="{{ __('Order, density and more') }}" aria-label="{{ __('Order, density and more') }}">{!! Icons::svg('ellipsis-vertical') !!}</button>
    <div class="mi-menu" id="mi-list-menu" popover aria-label="{{ __('Order, density and more') }}">
        <p class="mi-menu-title">{{ __('Sort by') }}</p>
        @foreach ($sortable as $key => $label)
            <a href="{{ $link(['sort' => $key, 'direction' => $turn($key)]) }}" class="{{ $params['sort'] === $key ? 'mi-on' : '' }}" {!! $params['sort'] === $key ? 'aria-current="true"' : '' !!}>{{ $label }}@if ($params['sort'] === $key){!! Icons::svg($params['direction'] === 'asc' ? 'arrow-up' : 'arrow-down', 'mi-i-s') !!}<span class="sr-only">{{ $params['direction'] === 'asc' ? __('Ascending') : __('Descending') }}</span>@endif</a>
        @endforeach
        @unless ($readonly)
            <p class="mi-menu-title">{{ __('Density') }}</p>
            <div class="mi-choice" role="group" aria-label="{{ __('Density') }}" data-mi-density="{{ route('master_inbox.density') }}">
                @foreach (['compact' => __('Compact'), 'regular' => __('Regular'), 'roomy' => __('Roomy')] as $key => $label)
                    <button type="button" value="{{ $key }}" aria-pressed="{{ $density === $key ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
        @endunless
        @if (\Modules\MasterInbox\Services\Features::enabled('shortcuts'))
            <button type="button" class="mi-keys-open" data-toggle="modal" data-target="#mi-keys">{!! Icons::svg('keyboard') !!}{{ __('Keyboard shortcuts') }}<kbd aria-hidden="true">?</kbd></button>
        @endif
    </div>
</div>
