{{-- The Master Inbox page: folders on the left, tickets in the middle, and a designed place for what other modules add. --}}
@extends('layouts.app')
@section('title', 'Master Inbox')

@php
    ob_start();
    \Eventy::action('masterinbox.panel', $conversations, $context, $params);
    $panel = trim(ob_get_clean());
@endphp

@section('stylesheets')
@include('masterinbox::partials.styles')
@endsection

@section('sidebar')
@include('masterinbox::partials.folders')
@endsection

@section('content')
@include('partials/flash_messages')
<div id="master-inbox" data-readonly="{{ (int)$readonly }}"
    @if (isset($snapshot))
        data-refresh="{{ route('master_inbox.refresh', $params + ['page' => $conversations->currentPage(), 'view_as' => $context['view_as_id']]) }}"
        data-interval="{{ \Modules\MasterInbox\Services\Features::interval() }}" data-since="{{ json_encode($snapshot['versions']) }}"
    @endif>
    <div class="mi-head">
        @include('masterinbox::refresh.title')
        @if (auth()->user()->isAdmin())
            <form class="mi-field" action="{{ route('master_inbox.index') }}" method="get">
                @foreach (['status', 'q'] as $key)
                    @if (isset($params[$key]) && !($key === 'status' && isset($extensions['folders'][$status]['personal_id'])))
                        <input type="hidden" name="{{ $key }}" value="{{ $params[$key] }}">
                    @endif
                @endforeach
                <label for="mi-as">{{ __('View As') }}</label>
                <select id="mi-as" name="view_as" class="form-control">
                    <option value="0">{{ __('My inbox') }}</option>
                    @foreach ($staff as $person)
                        <option value="{{ $person->id }}" {{ $context['view_as_id'] == $person->id ? 'selected' : '' }}>{{ $person->getFullName() }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-default">{{ __('View') }}</button></noscript>
            </form>
        @endif
    </div>
    @if ($readonly)
        <div class="alert alert-info mi-notice" role="status">
            <span>
                <strong>{{ __('Viewing as :name.', ['name' => $context['effective_user']->getFullName()]) }}</strong>
                {{ __('This view is read-only.') }}
                {{ __('Mailboxes this person sees: :count.', ['count' => $context['mailboxes']->count()]) }}
                @if ($context['assigned_only'])
                    {{ __('Showing assigned, created and watched tickets only.') }}
                @endif
            </span>
            <a class="btn btn-default btn-sm" href="{{ route('master_inbox.index', ['view_as' => 0]) }}">{{ __('Stop viewing as') }}</a>
        </div>
    @elseif ($context['assigned_only'])
        <p class="mi-scope">{{ __('Showing assigned, created and watched tickets only.') }}</p>
    @endif
    @include('masterinbox::partials.toolbar')
    @if (\Modules\MasterInbox\Services\Features::enabled('shortcuts'))
        @include('masterinbox::shortcuts.help')
    @endif
    @if ($manageViews)
        @include('masterinbox::views.dialog')
    @endif
    @include('masterinbox::refresh.bulk')
    <div class="mi-body {{ $panel === '' ? '' : 'mi-with-panel' }}">
        @if (isset($snapshot))
            {!! \Modules\MasterInbox\Refresh\Snapshot::html($snapshot) !!}
        @else
            @include('masterinbox::refresh.frame')
        @endif
        @if ($panel !== '')
            <aside class="mi-panel" id="mi-panel">{!! $panel !!}</aside>
        @endif
    </div>
</div>
@endsection

@section('javascript')
@include('masterinbox::partials.script')
@if (\Modules\MasterInbox\Services\Features::enabled('shortcuts'))
    @include('masterinbox::shortcuts.script')
@endif
@if (\Modules\MasterInbox\Services\Features::enabled('preview'))
    @include('masterinbox::preview.script')
@endif
@if (\Modules\MasterInbox\Services\Features::enabled('refresh'))
    @include('masterinbox::refresh.script')
@endif
@if (\Modules\MasterInbox\Services\Features::enabled('snooze'))
    @include('masterinbox::snooze.script')
@endif
@if (\Modules\MasterInbox\Services\Features::enabled('filters'))
    @include('masterinbox::filters.script')
@endif
@if ($manageViews)
    @include('masterinbox::views.script')
@endif
@if (!$readonly && \Modules\MasterInbox\Services\Features::enabled('bulk'))
    @include('masterinbox::bulk.script')
@endif
@endsection
