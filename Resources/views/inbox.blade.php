{{-- The Master Inbox page: folders on the left, tickets in the middle, and a designed place for what other modules add. --}}
@extends('layouts.app')
@section('title', 'Master Inbox')

@php
    $readonly = (bool)$context['view_as_id'];
    $status = $params['status'];
    $manageViews = !$readonly && \Modules\MasterInbox\Services\Features::enabled('views');
    $folder = $folders[$status] ?? ucfirst($status);
    // An address of this list with some of its parameters changed. Null leaves one out.
    $link = function ($changes) use ($params) {
        return route('master_inbox.index', array_merge($params, $changes));
    };
    // A mailbox keeps its dot from its ID, for every person and on every page. The style sheet holds twelve.
    $tone = function ($id) {
        return 'mi-tone-'.($id % 12 + 1);
    };
    $narrowed = isset($params['q']) || isset($params['mailbox']) || isset($params['filters']);
    $clear = $link(['q' => null, 'mailbox' => null, 'filters' => null]);
    // A heading sorts, except one that another module added for display only.
    $sortable = array_filter($columns, function ($key) use ($extensions) {
        return !isset($extensions['columns'][$key]) || isset($extensions['columns'][$key]['sort']);
    }, ARRAY_FILTER_USE_KEY);
    // The other direction for the column in use, and ascending for any other.
    $turn = function ($key) use ($params) {
        return $params['sort'] === $key && $params['direction'] === 'asc' ? 'desc' : 'asc';
    };
    $arrow = $params['direction'] === 'asc' ? '↑' : '↓';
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
<div id="master-inbox" data-readonly="{{ (int)$readonly }}">
    <div class="mi-head">
        <h2 class="mi-title">{{ $folder }} <small>{{ __($conversations->total() === 1 ? ':count conversation' : ':count conversations', ['count' => number_format($conversations->total())]) }}</small></h2>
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
    @if ($manageViews)
        @include('masterinbox::views.dialog')
    @endif
    @if ($bulk)
        <form id="mi-bulk" class="mi-bulk" method="post" aria-label="{{ __('Actions for the ticked tickets') }}">
            {{ csrf_field() }}
            <strong aria-live="polite"><span data-mi-ticked>0</span> {{ __('selected') }}</strong>
            @foreach ($bulk as $action)
                @if (!empty($action['picker']))
                    @include('masterinbox::bulk.controls')
                @else
                    <button class="btn btn-default btn-sm" formaction="{{ $action['url'] }}">{{ $action['label'] }}</button>
                @endif
            @endforeach
            <button type="button" class="btn btn-link btn-sm" data-mi-clear>{{ __('Clear') }}</button>
        </form>
    @endif
    <div class="mi-body {{ $panel === '' ? '' : 'mi-with-panel' }}">
        <div class="mi-list">
            @if ($conversations->count())
                <div class="dropdown mi-sort">
                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">{{ __('Sort') }}: {{ $columns[$params['sort']] }} {{ $arrow }} <span class="caret"></span></button>
                    <ul class="dropdown-menu">
                        @foreach ($sortable as $key => $label)
                            <li class="{{ $params['sort'] === $key ? 'active' : '' }}"><a href="{{ $link(['sort' => $key, 'direction' => $turn($key)]) }}">{{ $label }} {{ $params['sort'] === $key ? $arrow : '' }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="mi-scroll">
                    <table class="table mi-table">
                        <thead><tr>
                            @if ($bulk)
                                <th scope="col" class="mi-cell-select"><input type="checkbox" data-mi-all aria-label="{{ __('Select every ticket on this page') }}"></th>
                            @endif
                            @foreach ($columns as $key => $label)
                                <th scope="col" class="mi-cell-{{ $key }}" aria-sort="{{ $params['sort'] === $key ? ($params['direction'] === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                    @if (isset($sortable[$key]))
                                        <a href="{{ $link(['sort' => $key, 'direction' => $turn($key)]) }}">{{ $label }} {{ $params['sort'] === $key ? $arrow : '' }}</a>
                                    @else
                                        {{ $label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                        @foreach ($conversations as $ticket)
                            @include('masterinbox::partials.row')
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mi-foot">
                    <span>{{ __(':from–:to of :total', ['from' => number_format($conversations->firstItem()), 'to' => number_format($conversations->lastItem()), 'total' => number_format($conversations->total())]) }}</span>
                    @if ($conversations->hasPages())
                        <nav class="mi-pages" aria-label="{{ __('Inbox pages') }}">
                            @if (!$conversations->onFirstPage())
                                <a class="btn btn-default btn-sm" rel="prev" href="{{ $conversations->previousPageUrl() }}">{{ __('Previous') }}</a>
                            @endif
                            <span>{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
                            @if ($conversations->hasMorePages())
                                <a class="btn btn-default btn-sm" rel="next" href="{{ $conversations->nextPageUrl() }}">{{ __('Next') }}</a>
                            @endif
                        </nav>
                    @endif
                </div>
            @else
                <div class="mi-empty">
                    <i class="glyphicon glyphicon-inbox" aria-hidden="true"></i>
                    @if ($conversations->total())
                        <p>{{ __('There are no tickets on this page.') }}</p>
                        <a class="btn btn-default" href="{{ $link([]) }}">{{ __('Go to the first page') }}</a>
                    @elseif ($narrowed)
                        <p>{{ __('No tickets in :folder match your search.', ['folder' => $folder]) }}</p>
                        <a class="btn btn-default" href="{{ $clear }}">{{ __('Clear filters') }}</a>
                    @else
                        <p>{{ __('There are no tickets in :folder.', ['folder' => $folder]) }}</p>
                    @endif
                </div>
            @endif
        </div>
        @if ($panel !== '')
            <aside class="mi-panel" id="mi-panel">{!! $panel !!}</aside>
        @endif
    </div>
</div>
@endsection

@section('javascript')
@include('masterinbox::partials.script')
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
