{{-- Inbox settings: every switch with what it does, in groups, followed by the sections other modules add. --}}
@extends('layouts.app')
@section('title', __('Inbox settings'))

@section('stylesheets')
@include('masterinbox::screen.styles')
@endsection

@section('content')
@php
    ob_start();
    \Eventy::action('masterinbox.settings', auth()->user());
    $more = trim(ob_get_clean());
    // Each switch by its saved name, with one line for the person deciding on it.
    $groups = [
        __('Where it opens') => [
            'landing' => __('Turn this off to restore the dashboard. Direct ticket links always open the ticket.'),
            'entry' => __('Adds an Inbox link with a count to every mailbox. It opens this inbox for that mailbox.'),
        ],
        __('Finding tickets') => [
            'filters' => __('Narrow the list by who has a ticket, how old it is and when it was created.'),
            'views' => __('Adds Waiting on us and Waiting on customer, and lets each person save a search as a folder of their own.'),
        ],
        __('Working on tickets') => [
            'preview' => __('Open a ticket beside the list, with everything its full page has: editor, files, drafts, and what other modules add.'),
            'bulk' => __('Assign, close, reopen, move or mark as spam several ticked tickets at once.'),
            'snooze' => __('A person can put a ticket away until a date. It returns earlier when the customer writes.'),
            'shortcuts' => __('Move through the list and act on a ticket from the keyboard. Each person can turn them off.'),
        ],
        __('Keeping up to date') => [
            'refresh' => __('New tickets appear without reloading, and a ticket shows who else has it open.'),
        ],
    ];
    $titles = ['landing' => 'Open All Mail after sign-in'] + $parts;
    // A switch no group names yet still gets its row.
    if ($rest = array_diff_key($titles, array_merge(...array_values($groups)))) {
        $groups[__('More')] = array_fill_keys(array_keys($rest), '');
    }
@endphp
<div class="section-heading">{{ __('Inbox settings') }}</div>
@include('partials/flash_messages')
<div id="mi-settings">
    <form class="mi-switches" method="post" action="{{ route('master_inbox.settings') }}">
        {{ csrf_field() }}
        @foreach ($groups as $heading => $switches)
            <div class="mi-switch-group">
                <h3>{{ $heading }}</h3>
                @foreach ($switches as $key => $help)
                    <div class="mi-switch">
                        <div>
                            <label for="mi-{{ $key }}">{{ __($titles[$key]) }}</label>
                            @if ($help !== '')
                                <p class="form-help" id="mi-{{ $key }}-help">{{ $help }}</p>
                            @endif
                        </div>
                        <input type="hidden" name="{{ $key }}" value="0">
                        <div class="onoffswitch-wrap"><div class="onoffswitch">
                            <input type="checkbox" name="{{ $key }}" value="1" id="mi-{{ $key }}" class="onoffswitch-checkbox" {!! $help !== '' ? 'aria-describedby="mi-'.$key.'-help"' : '' !!} {{ \Modules\MasterInbox\Services\Features::enabled($key) ? 'checked' : '' }}>
                            <label class="onoffswitch-label" for="mi-{{ $key }}"></label>
                        </div></div>
                    </div>
                    @if ($key === 'refresh')
                        <div class="mi-switch mi-switch-under">
                            <label for="mi-interval">{{ __('Refresh interval (seconds)') }}</label>
                            <input class="form-control" id="mi-interval" type="number" name="interval" min="15" max="3600" value="{{ \Modules\MasterInbox\Services\Features::interval() }}" required>
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
        <div class="mi-switches-save">
            <button class="btn btn-primary">{{ __('Save') }}</button>
            <a class="btn btn-link" href="{{ route('master_inbox.index') }}">{{ __('Go to the inbox') }}</a>
        </div>
    </form>
    @if ($more !== '')
        <div class="mi-more">{!! $more !!}</div>
    @endif
</div>
@endsection
