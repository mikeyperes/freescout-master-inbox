{{-- Search, the mailbox menu and the filters other modules add. The menu's entries are links, so a mailbox opens at once. --}}
@php $chosen = $context['mailboxes']->firstWhere('id', $params['mailbox'] ?? 0); @endphp
<form method="get" action="{{ route('master_inbox.index') }}" class="mi-toolbar" role="search">
    @foreach (['status', 'mailbox', 'sort', 'direction', 'view_as'] as $key)
        @if (isset($params[$key]))
            <input type="hidden" name="{{ $key }}" value="{{ $params[$key] }}">
        @endif
    @endforeach
    <div class="mi-search">
        <label class="sr-only" for="mi-search">{{ __('Search conversations') }}</label>
        <input class="form-control" type="search" id="mi-search" name="q" maxlength="200" value="{{ $params['q'] ?? '' }}" placeholder="{{ __('Search conversations') }}">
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
    @foreach ($extensions['filters'] as $key => $filter)
        <div class="mi-field">
            <label for="mi-filter-{{ $key }}">{{ $filter['label'] }}</label>
            @if (isset($filter['options']))
                <select class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]">
                    <option value="">{{ __('Any') }}</option>
                    @foreach ($filter['options'] as $value => $label)
                        <option value="{{ $value }}" {{ ($params['filters'][$key] ?? '') === (string)$value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            @else
                <input class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]" maxlength="200" value="{{ $params['filters'][$key] ?? '' }}">
            @endif
        </div>
    @endforeach
    <button class="btn btn-primary">{{ __('Search') }}</button>
    @if ($narrowed)
        <a class="btn btn-link" href="{{ $clear }}">{{ __('Clear filters') }}</a>
    @endif
</form>
