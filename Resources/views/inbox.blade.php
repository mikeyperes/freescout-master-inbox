@extends('layouts.app')
@section('title', 'Master Inbox')

@section('content')
@include('partials/flash_messages')
@php
    $readonly = (bool)$context['view_as_id'];
    $status = $params['status'];
    $index = route('master_inbox.index');
    $link = function ($changes) use ($params) {
        return route('master_inbox.index', array_merge($params, $changes));
    };
@endphp
<div id="master-inbox" class="container-fluid" data-readonly="{{ (int)$readonly }}">
    <h2>Master Inbox <small>{{ $folders[$status] ?? ucfirst($status) }}</small></h2>
    @if ($readonly)
        <div class="alert alert-info" role="status">
            Viewing as {{ $context['effective_user']->getFullName() }}. This view is read-only.
            <a class="alert-link" href="{{ route('master_inbox.index', ['view_as' => 0]) }}">Stop viewing as</a>
        </div>
    @endif
    @if (auth()->user()->isAdmin())
        <form class="form-inline" action="{{ $index }}" method="get">
            <label for="mi-as">View As</label>
            <select id="mi-as" name="view_as" class="form-control">
                <option value="0">My inbox</option>
                @foreach ($staff as $person)
                    <option value="{{ $person->id }}" {{ $context['view_as_id'] == $person->id ? 'selected' : '' }}>{{ $person->getFullName() }}</option>
                @endforeach
            </select>
            <button class="btn btn-default">View</button>
            @unless ($readonly)
                <a class="btn btn-link" href="{{ route('master_inbox.settings') }}">Master Inbox settings</a>
            @endunless
        </form>
    @endif
    @if ($context['assigned_only'])
        <p class="help-block">Showing assigned, created and watched tickets only.</p>
    @endif
    <form method="get" action="{{ $index }}" class="form-inline">
        @foreach (['status', 'sort', 'direction', 'view_as'] as $key)
            @if (isset($params[$key]))
                <input type="hidden" name="{{ $key }}" value="{{ $params[$key] }}">
            @endif
        @endforeach
        <label class="sr-only" for="mi-mailbox">Mailbox</label>
        <select class="form-control" name="mailbox" id="mi-mailbox">
            <option value="">All Mailboxes</option>
            @foreach ($context['mailboxes'] as $mailbox)
                <option value="{{ $mailbox->id }}" {{ ($params['mailbox'] ?? '') == $mailbox->id ? 'selected' : '' }}>{{ $mailbox->name }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="mi-search">Search conversations</label>
        <input class="form-control" type="search" id="mi-search" name="q" maxlength="200" value="{{ $params['q'] ?? '' }}" placeholder="Search conversations">
        @foreach ($extensions['filters'] as $key => $filter)
            <label for="mi-filter-{{ $key }}">{{ $filter['label'] }}</label>
            @if (isset($filter['options']))
                <select class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]">
                    <option value="">Any</option>
                    @foreach ($filter['options'] as $value => $label)
                        <option value="{{ $value }}" {{ ($params['filters'][$key] ?? '') === (string)$value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            @else
                <input class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]" maxlength="200" value="{{ $params['filters'][$key] ?? '' }}">
            @endif
        @endforeach
        <button class="btn btn-primary">Search</button>
        <a class="btn btn-link" href="{{ $link(['q' => null, 'mailbox' => null, 'filters' => null]) }}">Clear filters</a>
    </form>
    <ul class="nav nav-pills" aria-label="Folders">
        @foreach ($folders as $key => $label)
            <li class="{{ $status === $key ? 'active' : '' }}">
                <a href="{{ $link(['status' => $key]) }}">{{ $label }} <span class="badge">{{ number_format($counts[$key]) }}</span></a>
            </li>
        @endforeach
    </ul>
    @if ($bulk)
        <form id="mi-bulk" method="post">
            {{ csrf_field() }}
            @foreach ($bulk as $action)
                <button class="btn btn-default" formaction="{{ $action['url'] }}">{{ $action['label'] }}</button>
            @endforeach
        </form>
    @endif
    @php
        ob_start();
        \Eventy::action('masterinbox.panel', $conversations, $context, $params);
        $panel = trim(ob_get_clean());
    @endphp
    <div class="row">
        <div class="{{ $panel === '' ? 'col-xs-12' : 'col-md-8' }}">
            <div class="table-responsive">
                <table class="table table-hover mi-table">
                    <thead><tr>
                        @if ($bulk)
                            <th scope="col">Select</th>
                        @endif
                        @foreach ($columns as $key => $label)
                            @php
                                $selected = $params['sort'] === $key;
                                $next = $selected && $params['direction'] === 'asc' ? 'desc' : 'asc';
                            @endphp
                            <th scope="col" aria-sort="{{ $selected ? ($params['direction'] === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                @if (!isset($extensions['columns'][$key]) || isset($extensions['columns'][$key]['sort']))
                                    <a href="{{ $link(['sort' => $key, 'direction' => $next]) }}">{{ $label }} {{ $selected ? ($next === 'desc' ? '↑' : '↓') : '' }}</a>
                                @else
                                    {{ $label }}
                                @endif
                            </th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                    @foreach ($conversations as $ticket)
                        <tr data-ticket="{{ $ticket->id }}">
                            @if ($bulk)
                                <td><input type="checkbox" form="mi-bulk" name="ids[]" value="{{ $ticket->id }}" aria-label="Select ticket {{ $ticket->number }}"></td>
                            @endif
                            <td>{{ optional($ticket->mailbox)->name }}</td>
                            <td>
                                {{ optional($ticket->customer)->getFullName() }}
                                <div class="text-muted">{{ $ticket->customer_email }}</div>
                            </td>
                            <td>
                                @if ($ticket->has_attachments)
                                    <span class="glyphicon glyphicon-paperclip" aria-label="Attachments"></span>
                                @endif
                                @if ($readonly)
                                    #{{ $ticket->number }} {{ $ticket->getSubject() }}
                                @else
                                    <a class="mi-ticket" href="{{ \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id) }}">#{{ $ticket->number }} {{ $ticket->getSubject() }}</a>
                                @endif
                                @if ($ticket->threads_count > 1)
                                    <span class="badge">{{ $ticket->threads_count }}</span>
                                @endif
                                <div class="text-muted">{{ $ticket->preview }}</div>
                                @if ($ticket->mi_last_replied_by_team)
                                    <small>Responded</small>
                                @elseif ($ticket->mi_waiting_on_team)
                                    <small>Awaiting Reply</small>
                                @endif
                                @if ($ticket->mi_needs_attention)
                                    <span class="label label-warning mi-attention-badge">Needs Attention</span>
                                    @unless ($readonly)
                                        <button type="button" class="btn btn-default btn-xs mi-hide-flag-btn" data-url="{{ route('master_inbox.hide_needs_attention', ['conversation_id' => $ticket->id]) }}">Hide Flag</button>
                                    @endunless
                                @endif
                                @unless ($readonly)
                                    @foreach (\Eventy::filter('masterinbox.row_actions', [], $ticket, $context) as $action)
                                        <form method="post" class="form-inline" action="{{ $action['url'] }}">
                                            {{ csrf_field() }}
                                            <button class="btn btn-default btn-xs">{{ $action['label'] }}</button>
                                        </form>
                                    @endforeach
                                @endunless
                            </td>
                            <td>{{ $ticket->user_id && $ticket->user ? $ticket->user->getFullName() : 'Unassigned' }}</td>
                            <td>{{ ucfirst($ticket->getStatusName()) }}</td>
                            <td>
                                @if ($ticket->mi_last_activity_at)
                                    {{ \App\User::dateDiffForHumans($ticket->mi_last_activity_at) }}
                                @endif
                            </td>
                            @foreach ($extensions['columns'] as $column)
                                <td>{{ $column['value']($ticket, $context) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if (!$conversations->count())
                <p>No matching conversations.</p>
            @endif
            <p>{{ number_format($conversations->total()) }} conversations</p>
            @if ($conversations->hasPages())
                <nav aria-label="Inbox pages">
                    @if (!$conversations->onFirstPage())
                        <a class="btn btn-default" href="{{ $conversations->previousPageUrl() }}">Previous</a>
                    @endif
                    {{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}
                    @if ($conversations->hasMorePages())
                        <a class="btn btn-default" href="{{ $conversations->nextPageUrl() }}">Next</a>
                    @endif
                </nav>
            @endif
        </div>
        @if ($panel !== '')
            <aside class="col-md-4" id="mi-panel">{!! $panel !!}</aside>
        @endif
    </div>
</div>
@endsection

@section('javascript')
// Keep native links usable with the keyboard and mouse.
jQuery(document).on('click', '#master-inbox tr[data-ticket]', function (event) {
    if (jQuery(event.target).closest('a,button,input,select,form,textarea').length || window.getSelection().toString()) return;
    var link = this.querySelector('.mi-ticket');
    if (link) window.location.href = link.href;
});

// Dismiss only this user's attention flag after the server confirms it.
jQuery(document).on('click', '#master-inbox .mi-hide-flag-btn', function () {
    var button = jQuery(this).prop('disabled', true);
    jQuery.ajax({
        url: button.data('url'),
        method: 'POST',
        headers: {'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')}
    }).done(function () {
        button.closest('tr').find('.mi-attention-badge').remove();
        button.replaceWith('<small>Hidden for 5 days</small>');
    }).fail(function () {
        button.prop('disabled', false);
        alert('Unable to hide the flag. Reload the inbox and check your access.');
    });
});
@endsection
