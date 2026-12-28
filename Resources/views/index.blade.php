@extends('layouts.app')

@section('title', 'Master Inbox')

@section('content')
@include('partials/flash_messages')

@php
    $statusLabels = [
        'inbox' => 'Inbox',
        'responded' => 'Responded',
        'closed' => 'Closed',
        'drafts' => 'Drafts',
        'spam' => 'Spam',
        'all' => 'All Mail',
        'active' => 'Active',
        'pending' => 'Pending',
    ];
    $pageTitle = $statusLabels[$statusFilter] ?? 'Master Inbox';
    $baseParams = [
        'mailbox' => $mailboxFilter ?: null,
        'q' => $search !== '' ? $search : null,
        'view_as' => $viewAsId ?: null,
    ];
    $buildParams = function (array $overrides = []) use ($baseParams) {
        return array_filter(array_merge($baseParams, $overrides), function ($value) {
            return $value !== null && $value !== '';
        });
    };
@endphp

<style>
.mi-topbar {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 20px 12px;
    border-bottom: 1px solid #e7ebf0;
    background: #fff;
    flex-wrap: wrap;
}
.mi-title {
    font-size: 18px;
    font-weight: 700;
    color: #202124;
}
.mi-subtitle {
    margin-top: 4px;
    font-size: 12px;
    color: #667085;
}
.mi-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.mi-view-as-form {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: nowrap;
}
.mi-view-as-label {
    margin: 0;
    font-size: 12px;
    color: #667085;
    white-space: nowrap;
}
.mi-view-as-select {
    min-width: 220px;
}
.mi-scope-banner {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 20px 12px;
    border-bottom: 1px solid #e7ebf0;
    background: #eef4ff;
    flex-wrap: wrap;
}
.mi-scope-main {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.mi-scope-pill {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 700;
}
.mi-scope-pill-muted {
    background: #fff;
    color: #475467;
    border: 1px solid #d6e4ff;
}
.mi-scope-name {
    font-size: 14px;
    font-weight: 700;
    color: #223047;
}
.mi-scope-note {
    font-size: 12px;
    color: #526581;
}
.mi-layout {
    display: flex;
    min-height: calc(100vh - 120px);
}
.mi-sidebar {
    width: 216px;
    flex-shrink: 0;
    padding: 10px 0 20px;
    border-right: 1px solid #e7ebf0;
    background: #f8fafc;
}
.mi-sidebar-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-right: 12px;
    padding: 8px 14px 8px 16px;
    border-radius: 0 22px 22px 0;
    color: #475467;
    text-decoration: none;
    font-size: 13px;
}
.mi-sidebar-item:hover,
.mi-sidebar-item:focus {
    background: #eaf2ff;
    color: #1d4ed8;
    text-decoration: none;
}
.mi-sidebar-item.active {
    background: #dbeafe;
    color: #1d4ed8;
    font-weight: 700;
}
.mi-sidebar-item .mi-count {
    margin-left: auto;
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
}
.mi-sidebar-item.active .mi-count {
    color: #1d4ed8;
}
.mi-sidebar-divider {
    margin: 8px 14px 8px 16px;
    border: none;
    border-top: 1px solid #dde4ee;
}
.mi-main {
    flex: 1;
    min-width: 0;
    padding: 18px 20px 24px;
}
.mi-shell {
    border: 1px solid #e7ebf0;
    border-radius: 8px;
    background: #fff;
    overflow: hidden;
}
.mi-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.mi-table thead th {
    padding: 10px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e7ebf0;
    font-size: 11px;
    font-weight: 700;
    color: #667085;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.mi-table tbody tr {
    cursor: pointer;
}
.mi-table tbody td {
    padding: 12px;
    border-bottom: 1px solid #eef2f6;
    vertical-align: middle;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mi-table tbody tr:last-child td {
    border-bottom: none;
}
.mi-table tbody tr:hover td {
    background: #f8fbff;
}
.mi-subject {
    font-size: 13px;
    font-weight: 700;
    color: #223047;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mi-preview {
    margin-top: 2px;
    font-size: 12px;
    color: #98a2b3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mi-badges {
    margin-top: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.mi-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.mi-pill-responded {
    background: #dcfce7;
    color: #166534;
}
.mi-pill-awaiting {
    background: #fef3c7;
    color: #92400e;
}
.mi-pill-alert {
    background: #fee2e2;
    color: #b91c1c;
}
.mi-pill-muted {
    background: #eef2f6;
    color: #667085;
}
.mi-status-pill {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    color: #fff;
}
.mi-hide-flag-btn {
    border: 0;
    background: #fff4f4;
    color: #b42318;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
}
.mi-hide-flag-btn:hover,
.mi-hide-flag-btn:focus {
    background: #ffe0e0;
    color: #912018;
    outline: none;
}
.mi-empty {
    text-align: center;
    padding: 72px 20px;
    color: #98a2b3;
}
.mi-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 12px;
    font-size: 12px;
    color: #667085;
}
@media (max-width: 980px) {
    .mi-layout {
        display: block;
    }
    .mi-sidebar {
        width: auto;
        border-right: 0;
        border-bottom: 1px solid #e7ebf0;
    }
    .mi-table {
        table-layout: auto;
    }
}
@media (max-width: 640px) {
    .mi-view-as-form {
        width: 100%;
    }
    .mi-view-as-select {
        min-width: 0;
        width: 100%;
    }
}
</style>

<div class="mi-topbar">
    <div>
        <div class="mi-title">{{ $pageTitle }}</div>
        <div class="mi-subtitle">
            @if ($viewAsUser)
                {{ __('Viewing exact inbox scope for :name', ['name' => $viewAsUser->getFullName()]) }}
            @elseif ($allMode)
                {{ __('Admin-wide view across all mailboxes') }}
            @else
                {{ __('Only conversations inside your current permissions scope are shown') }}
            @endif
            @if (!$allMode && $effectiveUser->canSeeOnlyAssignedConversations())
                &middot; {{ __('Assigned-only scope is active') }}
            @endif
        </div>
    </div>

    <div class="mi-controls">
        @if ($authUser->isAdmin())
            <form method="GET" action="{{ route('master_inbox.index') }}" class="mi-view-as-form">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                @if ($mailboxFilter)
                    <input type="hidden" name="mailbox" value="{{ $mailboxFilter }}">
                @endif
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                <label for="mi-view-as" class="mi-view-as-label">{{ __('View As') }}</label>
                <select id="mi-view-as" name="view_as" class="form-control input-sm mi-view-as-select" onchange="if (this.form.requestSubmit) { this.form.requestSubmit(); } else { this.form.submit(); }">
                    <option value="">{{ __('Admin: All Mail') }}</option>
                    @foreach ($viewAsUsers as $userOption)
                        <option value="{{ $userOption->id }}" @if ($viewAsId == $userOption->id) selected @endif>
                            {{ $userOption->getFullName() }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        <form method="GET" action="{{ route('master_inbox.index') }}" style="display:flex;align-items:center;gap:6px;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if ($mailboxFilter)
                <input type="hidden" name="mailbox" value="{{ $mailboxFilter }}">
            @endif
            @if ($viewAsId)
                <input type="hidden" name="view_as" value="{{ $viewAsId }}">
            @endif
            <div style="position:relative;">
                <i class="glyphicon glyphicon-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#98a2b3;font-size:12px;pointer-events:none;"></i>
                <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Search...') }}"
                    style="padding:6px 12px 6px 30px;border:1px solid #d0d5dd;border-radius:999px;font-size:13px;width:220px;background:#fff;">
            </div>
            @if ($search !== '')
                <a href="{{ route('master_inbox.index', $buildParams(['status' => $statusFilter])) }}" class="btn btn-default btn-sm" title="{{ __('Clear search') }}">
                    <i class="glyphicon glyphicon-remove"></i>
                </a>
            @endif
        </form>

        <div class="btn-group">
            <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown">
                @if ($mailboxFilter && $allMailboxes->where('id', (int) $mailboxFilter)->first())
                    @php $selectedMailbox = $allMailboxes->where('id', (int) $mailboxFilter)->first(); @endphp
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $mailboxColors[$selectedMailbox->id] ?? '#999' }};margin-right:6px;vertical-align:middle;"></span>
                    {{ $selectedMailbox->name }}
                @else
                    <i class="glyphicon glyphicon-th-list" style="margin-right:4px;color:#98a2b3;"></i>{{ __('All Mailboxes') }}
                @endif
                <span class="caret" style="margin-left:6px;"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-right">
                <li @if (!$mailboxFilter) class="active" @endif>
                    <a href="{{ route('master_inbox.index', $buildParams(['status' => $statusFilter, 'mailbox' => null])) }}">{{ __('All Mailboxes') }}</a>
                </li>
                <li class="divider"></li>
                @foreach ($allMailboxes as $mailbox)
                    <li @if ($mailboxFilter == $mailbox->id) class="active" @endif>
                        <a href="{{ route('master_inbox.index', $buildParams(['status' => $statusFilter, 'mailbox' => $mailbox->id])) }}">
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $mailboxColors[$mailbox->id] ?? '#999' }};margin-right:7px;vertical-align:middle;"></span>
                            {{ $mailbox->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

@if ($viewAsUser)
    <div class="mi-scope-banner">
        <div class="mi-scope-main">
            <span class="mi-scope-pill">{{ __('Viewing As') }}</span>
            <span class="mi-scope-name">{{ $viewAsUser->getFullName() }}</span>
            <span class="mi-scope-pill mi-scope-pill-muted">{{ __('Mailboxes in scope') }}: {{ number_format($scopeMailboxCount) }}</span>
            <span class="mi-scope-pill mi-scope-pill-muted">
                @if ($effectiveUser->canSeeOnlyAssignedConversations())
                    {{ __('Assigned-only scope') }}
                @else
                    {{ __('Mailbox-permission scope') }}
                @endif
            </span>
            <span class="mi-scope-pill mi-scope-pill-muted">{{ __('Visible now') }}: {{ number_format($conversations->total()) }}</span>
        </div>
        <div class="mi-scope-main">
            @if ($scopeMatchesAdminView)
                <span class="mi-scope-note">{{ __('This user currently has the same mailbox coverage as admin, so the list may look identical.') }}</span>
            @endif
            <a href="{{ route('master_inbox.index', $buildParams(['view_as' => null])) }}" class="btn btn-default btn-xs">{{ __('Stop Viewing As') }}</a>
        </div>
    </div>
@endif

<div class="mi-layout">
    <div class="mi-sidebar">
        @php
            $primaryItems = [
                'inbox' => ['label' => __('Inbox'), 'icon' => 'glyphicon-inbox'],
                'responded' => ['label' => __('Responded'), 'icon' => 'glyphicon-send'],
                'closed' => ['label' => __('Closed'), 'icon' => 'glyphicon-ok-circle'],
                'drafts' => ['label' => __('Drafts'), 'icon' => 'glyphicon-edit'],
                'spam' => ['label' => __('Spam'), 'icon' => 'glyphicon-ban-circle'],
            ];
        @endphp

        @foreach ($primaryItems as $key => $item)
            <a class="mi-sidebar-item {{ $statusFilter === $key ? 'active' : '' }}"
                href="{{ route('master_inbox.index', $buildParams(['status' => $key])) }}">
                <i class="glyphicon {{ $item['icon'] }}"></i>
                <span>{{ $item['label'] }}</span>
                @if (!empty($statusCounts[$key]))
                    <span class="mi-count">{{ number_format($statusCounts[$key]) }}</span>
                @endif
            </a>
        @endforeach

        <hr class="mi-sidebar-divider">

        <a class="mi-sidebar-item {{ $statusFilter === 'all' ? 'active' : '' }}"
            href="{{ route('master_inbox.index', $buildParams(['status' => 'all'])) }}">
            <i class="glyphicon glyphicon-list"></i>
            <span>{{ __('All Mail') }}</span>
            @if (!empty($statusCounts['all']))
                <span class="mi-count">{{ number_format($statusCounts['all']) }}</span>
            @endif
        </a>
    </div>

    <div class="mi-main">
        @if (count($conversations))
            <div class="mi-shell">
                <table class="mi-table">
                    <colgroup>
                        <col style="width:130px;">
                        <col style="width:180px;">
                        <col>
                        <col style="width:150px;">
                        <col style="width:98px;">
                        <col style="width:110px;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>{{ __('Mailbox') }}</th>
                            <th>{{ __('Customer') }}</th>
                            <th>{{ __('Conversation') }}</th>
                            <th>{{ __('Assigned') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th style="text-align:right;">{{ __('Last Activity') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($conversations as $conversation)
                            @php
                                $statusColor = \App\Conversation::$status_colors[$conversation->status] ?? '#667085';
                                $mailboxColor = $mailboxColors[$conversation->mailbox_id] ?? '#999';
                                $mailboxName = $conversation->mailbox ? $conversation->mailbox->name : '—';
                                $lastActivity = $conversation->mi_last_activity_at;
                            @endphp
                            <tr data-href="{{ $conversation->url() }}">
                                <td>
                                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $mailboxColor }};margin-right:6px;vertical-align:middle;"></span>
                                    <span style="font-size:12px;color:#475467;" title="{{ $mailboxName }}">{{ $mailboxName }}</span>
                                </td>
                                <td>
                                    <div style="font-size:13px;font-weight:700;color:#223047;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        @if ($conversation->customer)
                                            {{ $conversation->customer->getFullName(true) }}
                                        @endif
                                        @if ($conversation->threads_count > 1)
                                            <span class="mi-pill mi-pill-muted" style="margin-left:4px;">{{ $conversation->threads_count }}</span>
                                        @endif
                                    </div>
                                    <div class="mi-preview">{{ $conversation->customer_email }}</div>
                                </td>
                                <td>
                                    <div class="mi-subject">
                                        @if ($conversation->has_attachments)
                                            <i class="glyphicon glyphicon-paperclip" style="color:#98a2b3;font-size:11px;margin-right:4px;"></i>
                                        @endif
                                        #{{ $conversation->number }} {{ $conversation->getSubject() }}
                                    </div>
                                    <div class="mi-preview">{{ $conversation->preview ?: '' }}</div>
                                    <div class="mi-badges">
                                        @if ($conversation->mi_last_replied_by_team)
                                            <span class="mi-pill mi-pill-responded">{{ __('Responded') }}</span>
                                        @elseif ($conversation->mi_waiting_on_team)
                                            <span class="mi-pill mi-pill-awaiting">{{ __('Awaiting Reply') }}</span>
                                        @endif

                                        @if ($conversation->mi_needs_attention)
                                            <span class="mi-pill mi-pill-alert mi-attention-badge">{{ __('Needs Attention') }}</span>
                                            <button
                                                type="button"
                                                class="mi-hide-flag-btn"
                                                data-url="{{ route('master_inbox.hide_needs_attention', ['conversation_id' => $conversation->id]) }}"
                                                data-view-as="{{ $viewAsId }}">
                                                {{ __('Hide Flag') }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td style="font-size:12px;color:#475467;">
                                    @if ($conversation->user_id && $conversation->user)
                                        {{ $conversation->user->getFullName() }}
                                    @else
                                        <span style="color:#98a2b3;">{{ __('Unassigned') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="mi-status-pill" style="background:{{ $statusColor }};">
                                        {{ ucfirst($conversation->getStatusName()) }}
                                    </span>
                                </td>
                                <td style="text-align:right;font-size:12px;color:#667085;white-space:nowrap;">
                                    @if ($lastActivity)
                                        {{ \App\User::dateDiffForHumans($lastActivity) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mi-footer">
                <div>
                    <strong>{{ number_format($conversations->total()) }}</strong> {{ __('conversations') }}
                    &middot;
                    {{ $conversations->firstItem() }}-{{ $conversations->lastItem() }}
                </div>

                @if ($conversations->hasPages())
                    <div style="display:flex;align-items:center;gap:4px;">
                        @if (!$conversations->onFirstPage())
                            <a href="{{ $conversations->previousPageUrl() }}" class="btn btn-default btn-xs">
                                <i class="glyphicon glyphicon-chevron-left"></i>
                            </a>
                        @endif
                        <span>{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
                        @if ($conversations->hasMorePages())
                            <a href="{{ $conversations->nextPageUrl() }}" class="btn btn-default btn-xs">
                                <i class="glyphicon glyphicon-chevron-right"></i>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <div class="mi-empty">
                <i class="glyphicon glyphicon-inbox" style="font-size:42px;display:block;margin-bottom:14px;color:#d0d5dd;"></i>
                @if ($search !== '')
                    <p>{{ __('No conversations matched ":term"', ['term' => $search]) }}</p>
                    <a href="{{ route('master_inbox.index', $buildParams(['status' => $statusFilter, 'q' => null])) }}" class="btn btn-default btn-sm">{{ __('Clear Search') }}</a>
                @else
                    <p>{{ __('Nothing is showing in this scope right now.') }}</p>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

@section('javascript')
jQuery(document).on('click', '.mi-table tbody tr[data-href]', function(e) {
    if (jQuery(e.target).closest('a, button, input, select').length) {
        return;
    }

    window.location.href = jQuery(this).data('href');
});

jQuery(document).on('click', '.mi-hide-flag-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();

    var button = jQuery(this);
    var row = button.closest('tr');
    var payload = {};
    var viewAs = button.data('view-as');

    if (viewAs) {
        payload.view_as = viewAs;
    }

    button.prop('disabled', true).text('{{ __('Hiding...') }}');

    jQuery.ajax({
        url: button.data('url'),
        method: 'POST',
        data: payload,
        headers: {
            'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            row.find('.mi-attention-badge').remove();
            button.replaceWith('<span class="mi-pill mi-pill-muted">{{ __('Hidden for 5 days') }}</span>');
        },
        error: function(xhr) {
            button.prop('disabled', false).text('{{ __('Hide Flag') }}');
            var message = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : '{{ __('Unable to hide the flag right now.') }}';
            alert(message);
        }
    });
});
@endsection
