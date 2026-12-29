{{-- What a person should know about this list: a message, whose inbox it is, and everything that narrows it, each with its own way out. --}}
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
@include('partials/flash_messages')
@if ($readonly)
    <div class="mi-notice" role="status">
        <span><strong>{{ __('Viewing as :name.', ['name' => $context['effective_user']->getFullName()]) }}</strong>
            {{ __('This view is read-only.') }}
            {{ __('Mailboxes this person sees: :count.', ['count' => $context['mailboxes']->count()]) }}
            @if ($context['assigned_only'])
                {{ __('Showing assigned, created and watched tickets only.') }}
            @endif
        </span>
        <a class="btn btn-default btn-sm" href="{{ route('master_inbox.index', ['view_as' => 0]) }}">{{ __('Stop viewing as') }}</a>
    </div>
@elseif ($context['assigned_only'])
    <p class="mi-notice">{{ __('Showing assigned, created and watched tickets only.') }}</p>
@endif
@if ($manageViews && !empty($extensions['folders'][$status]['unavailable']))
    <p class="mi-notice">{{ __('This view contains a mailbox or filter that is no longer available.') }}</p>
@endif
@if ($applied)
    <div class="mi-applied">
        @foreach ($applied as list($name, $value, $without))
            <a href="{{ $without }}" title="{{ __('Remove: :name', ['name' => $name]) }}"><span class="mi-soft">{{ $name }}</span> <span class="mi-clip">{{ $value }}</span> <span aria-hidden="true">&times;</span></a>
        @endforeach
        <a class="mi-applied-all" href="{{ $clear }}">{{ __('Clear filters') }}</a>
    </div>
@endif
