{{-- Search, the mailbox menu and one Filters button. What narrows the list is named under them, each with its own way out. --}}
@php
    $chosen = $context['mailboxes']->firstWhere('id', $params['mailbox'] ?? 0);
    $filtered = $params['filters'] ?? [];
    // One entry for each thing that narrows the list: its name, its value, and the list without it.
    $applied = [];
    if (isset($params['q'])) {
        $applied[] = [__('Search'), $params['q'], $link(['q' => null])];
    }
    if ($chosen) {
        $applied[] = [__('Mailbox'), $chosen->name, $link(['mailbox' => null])];
    }
    foreach ($filtered as $key => $value) {
        $applied[] = [$extensions['filters'][$key]['label'], $extensions['filters'][$key]['options'][$value] ?? $value,
            $link(['filters' => array_diff_key($filtered, [$key => true]) ?: null])];
    }
@endphp
<form method="get" action="{{ route('master_inbox.index') }}" class="mi-toolbar" role="search">
    @foreach (['status', 'mailbox', 'sort', 'direction', 'view_as'] as $key)
        @if (isset($params[$key]))
            <input type="hidden" name="{{ $key }}" value="{{ $params[$key] }}">
        @endif
    @endforeach
    <div class="mi-search">
        <label class="sr-only" for="mi-search">{{ __('Search conversations') }}</label>
        <input class="form-control" type="search" id="mi-search" name="q" maxlength="200" value="{{ $params['q'] ?? '' }}" placeholder="{{ __('Search conversations') }}">
        <button class="btn btn-primary">{{ __('Search') }}</button>
    </div>
    <div class="dropdown mi-mailboxes">
        <button type="button" class="btn btn-default dropdown-toggle" id="mi-mailbox" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            @if ($chosen)
                <span class="mi-dot {{ $tone($chosen->id) }}"></span><span class="mi-clip">{{ $chosen->name }}</span>
            @else
                {{ __('All Mailboxes') }}
            @endif
            <span class="caret"></span>
        </button>
        <ul class="dropdown-menu" aria-labelledby="mi-mailbox">
            <li class="{{ $chosen ? '' : 'active' }}"><a href="{{ $link(['mailbox' => null]) }}">{{ __('All Mailboxes') }}</a></li>
            <li class="divider" role="separator"></li>
            @foreach ($context['mailboxes'] as $mailbox)
                <li class="{{ $chosen && $chosen->id == $mailbox->id ? 'active' : '' }}"><a href="{{ $link(['mailbox' => $mailbox->id]) }}" title="{{ $mailbox->name }}"><span class="mi-dot {{ $tone($mailbox->id) }}"></span>{{ $mailbox->name }}</a></li>
            @endforeach
        </ul>
    </div>
    @if ($extensions['filters'])
        <button type="button" class="btn btn-default mi-filters-open collapsed" data-toggle="collapse" data-target="#mi-filters" aria-controls="mi-filters" aria-expanded="false"><i class="glyphicon glyphicon-filter" aria-hidden="true"></i> {{ __('Filters') }}@if ($filtered) <span class="mi-number">{{ count($filtered) }}</span>@endif <span class="caret"></span></button>
    @endif
    <div class="mi-tools">
        @if ($manageViews)
            @include('masterinbox::views.controls')
        @endif
        @if (\Modules\MasterInbox\Services\Features::enabled('shortcuts'))
            <button type="button" class="btn btn-default mi-keys-open" data-toggle="modal" data-target="#mi-keys"><span class="mi-key" aria-hidden="true">?</span> {{ __('Shortcuts') }}</button>
        @endif
    </div>
    @if ($extensions['filters'])
        <div class="collapse mi-filters" id="mi-filters">
            <div class="mi-filters-box">
                <div class="mi-fields">
                    @include('masterinbox::filters.fields')
                </div>
                <button class="btn btn-primary btn-sm">{{ __('Apply filters') }}</button>
            </div>
        </div>
    @endif
    @if ($applied)
        <div class="mi-applied">
            @foreach ($applied as list($name, $value, $without))
                <a href="{{ $without }}" title="{{ __('Remove: :name', ['name' => $name]) }}"><span class="mi-soft">{{ $name }}</span> <span class="mi-clip">{{ $value }}</span> <span class="mi-cross" aria-hidden="true">&times;</span></a>
            @endforeach
            <a class="mi-applied-all" href="{{ $clear }}">{{ __('Clear filters') }}</a>
        </div>
    @endif
</form>
