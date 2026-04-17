@extends('layouts.app')

@section('title', 'Master Inbox')

@section('content')
<style>
/* ── Top bar ── */
.mi-topbar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 16px 10px 20px;
    border-bottom: 1px solid #e8eaed;
    background: #fff;
    flex-wrap: wrap; gap: 8px;
}

/* ── Layout ── */
.mi-layout { display: flex; min-height: calc(100vh - 100px); }

/* ── Sidebar ── */
.mi-sidebar {
    width: 200px; flex-shrink: 0;
    padding: 8px 0 20px;
    border-right: 1px solid #e8eaed;
    background: #f8f9fa;
}
.mi-sidebar-item {
    display: flex; align-items: center; gap: 10px;
    padding: 7px 14px 7px 16px;
    border-radius: 0 20px 20px 0;
    margin-right: 12px;
    text-decoration: none; color: #444;
    font-size: 13.5px;
    transition: background 0.1s;
    white-space: nowrap;
}
.mi-sidebar-item:hover  { background: #e8eaed; color: #222; text-decoration: none; }
.mi-sidebar-item.active { background: #d3e3fd; color: #0b57d0; font-weight: 700; text-decoration: none; }
.mi-sidebar-item .mi-icon  { font-size: 14px; width: 17px; text-align: center; flex-shrink: 0; }
.mi-sidebar-item .mi-label { flex: 1; }
.mi-sidebar-item .mi-count { font-size: 12px; font-weight: 700; color: #999; margin-left: auto; }
.mi-sidebar-item.active .mi-count { color: #0b57d0; }
.mi-sidebar-divider { margin: 6px 12px 6px 16px; border: none; border-top: 1px solid #e0e0e0; }

/* ── Main ── */
.mi-main { flex: 1; min-width: 0; padding: 14px 20px 24px; }

/* ── Table ── */
.mi-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.mi-table thead th {
    padding: 9px 10px;
    background: #f5f7f9;
    border-bottom: 2px solid #e0e0e0;
    font-size: 11px; font-weight: 700; color: #8b98a6;
    text-transform: uppercase; letter-spacing: 0.3px;
    white-space: nowrap;
}
.mi-table tbody tr { cursor: pointer; }
.mi-table tbody td {
    padding: 9px 10px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
    overflow: hidden; white-space: nowrap; text-overflow: ellipsis;
}
.mi-table tbody tr:last-child td { border-bottom: none; }
.mi-table tbody tr:hover td { background: #eef3fb; }
</style>

{{-- Top bar: title + search + mailbox filter (full width, above sidebar) --}}
<div class="mi-topbar">
    <div>
        @php
            $allLabels = ['inbox' => 'Inbox', 'sent' => 'Sent', 'closed' => 'Closed', 'drafts' => 'Drafts', 'spam' => 'Spam', 'all' => 'All Mail'];
            $pageTitle = $allLabels[$statusFilter] ?? ucfirst($statusFilter);
        @endphp
        <span style="font-size:17px;font-weight:700;color:#202124;">{{ $pageTitle }}</span>
        @if($mailboxFilter && $allMailboxes->where('id', (int)$mailboxFilter)->first())
            @php $selMbTop = $allMailboxes->where('id', (int)$mailboxFilter)->first(); @endphp
            <span style="font-size:12px;color:#888;margin-left:8px;">
                <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $mailboxColors[$selMbTop->id] }};margin-right:3px;vertical-align:middle;"></span>
                {{ $selMbTop->name }}
            </span>
        @endif
    </div>

    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        {{-- Search --}}
        <form method="GET" action="{{ route('master_inbox.index') }}" style="display:flex;gap:6px;align-items:center;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if($mailboxFilter)<input type="hidden" name="mailbox" value="{{ $mailboxFilter }}">@endif
            <div style="position:relative;">
                <i class="glyphicon glyphicon-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#bbb;font-size:12px;pointer-events:none;"></i>
                <input type="text" name="q" value="{{ $search }}" placeholder="Search..."
                       style="padding:6px 12px 6px 30px;border:1px solid #ddd;border-radius:20px;font-size:13px;width:200px;outline:none;background:#fff;">
            </div>
            @if($search)
                <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mailboxFilter])) }}"
                   class="btn btn-default btn-sm" style="border-radius:20px;" title="Clear search">
                    <i class="glyphicon glyphicon-remove"></i>
                </a>
            @endif
        </form>

        {{-- Mailbox filter --}}
        <div class="btn-group">
            <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown"
                    style="border-radius:20px;padding:5px 14px;">
                @if($mailboxFilter && $allMailboxes->where('id', (int)$mailboxFilter)->first())
                    @php $selMb = $allMailboxes->where('id', (int)$mailboxFilter)->first(); @endphp
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $mailboxColors[$selMb->id] }};margin-right:5px;vertical-align:middle;"></span>
                    {{ $selMb->name }}
                @else
                    <i class="glyphicon glyphicon-th-list" style="margin-right:4px;color:#aaa;"></i>All Mailboxes
                @endif
                <span class="caret" style="margin-left:4px;"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-right">
                <li @if(!$mailboxFilter) class="active" @endif>
                    <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'q' => $search])) }}">All Mailboxes</a>
                </li>
                <li class="divider"></li>
                @foreach($allMailboxes as $mb)
                    <li @if($mailboxFilter == $mb->id) class="active" @endif>
                        <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mb->id, 'q' => $search])) }}">
                            <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:{{ $mailboxColors[$mb->id] }};margin-right:7px;vertical-align:middle;"></span>
                            {{ $mb->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

<div class="mi-layout">

    {{-- Sidebar --}}
    <div class="mi-sidebar">
        @php
            $sidebarItems = [
                'inbox'  => ['label' => 'Inbox',  'icon' => 'glyphicon-inbox'],
                'sent'   => ['label' => 'Sent',   'icon' => 'glyphicon-send'],
                'closed' => ['label' => 'Closed', 'icon' => 'glyphicon-ok-circle'],
                'drafts' => ['label' => 'Drafts', 'icon' => 'glyphicon-edit'],
                'spam'   => ['label' => 'Spam',   'icon' => 'glyphicon-ban-circle'],
            ];
            $secondaryItems = [
                'all'    => ['label' => 'All Mail', 'icon' => 'glyphicon-list'],
            ];
        @endphp

        @foreach($sidebarItems as $key => $item)
            @php $count = $statusCounts[$key] ?? 0; @endphp
            <a class="mi-sidebar-item {{ $statusFilter === $key ? 'active' : '' }}"
               href="{{ route('master_inbox.index', array_filter(['status' => $key, 'mailbox' => $mailboxFilter, 'q' => $search])) }}">
                <i class="glyphicon {{ $item['icon'] }} mi-icon"></i>
                <span class="mi-label">{{ $item['label'] }}</span>
                @if($count) <span class="mi-count">{{ number_format($count) }}</span> @endif
            </a>
        @endforeach

        <hr class="mi-sidebar-divider">

        @foreach($secondaryItems as $key => $item)
            @php $count = $statusCounts[$key] ?? 0; @endphp
            <a class="mi-sidebar-item {{ $statusFilter === $key ? 'active' : '' }}"
               href="{{ route('master_inbox.index', array_filter(['status' => $key, 'mailbox' => $mailboxFilter, 'q' => $search])) }}">
                <i class="glyphicon {{ $item['icon'] }} mi-icon"></i>
                <span class="mi-label">{{ $item['label'] }}</span>
                @if($count) <span class="mi-count">{{ number_format($count) }}</span> @endif
            </a>
        @endforeach
    </div>

    {{-- Main Content --}}
    <div class="mi-main">

        @if(count($conversations) > 0)
            <div style="border:1px solid #e0e0e0;border-radius:4px;background:#fff;overflow:hidden;">
                <table class="mi-table">
                    <colgroup>
                        <col style="width:110px;">
                        <col style="width:160px;">
                        <col>
                        <col style="width:110px;">
                        <col style="width:72px;">
                        <col style="width:52px;">
                        <col style="width:94px;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Mailbox</th>
                            <th>Customer</th>
                            <th>Subject</th>
                            <th>Assigned</th>
                            <th style="text-align:center;">Status</th>
                            <th style="text-align:center;">#</th>
                            <th style="text-align:right;">Last Reply</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($conversations as $conv)
                            @php
                                $statusColors = \App\Conversation::$status_colors;
                                $statusColor  = $statusColors[$conv->status] ?? '#999';
                                $statusName   = $conv->getStatusName();
                                $mbColor      = $mailboxColors[$conv->mailbox_id] ?? '#999';
                                $mbName       = $conv->mailbox ? $conv->mailbox->name : '—';
                                $lastReply    = $conv->last_reply_at ?: $conv->created_at;
                            @endphp
                            <tr data-href="{{ $conv->url() }}">
                                <td>
                                    <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $mbColor }};margin-right:5px;vertical-align:middle;"></span>
                                    <span style="font-size:12px;color:#555;" title="{{ $mbName }}">{{ $mbName }}</span>
                                </td>
                                <td>
                                    <div style="font-size:13px;font-weight:600;color:#333;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        @if($conv->customer){{ $conv->customer->getFullName(true) }}@endif
                                        @if($conv->threads_count > 1)
                                            <span style="background:#e8eaed;color:#666;font-size:10px;font-weight:700;padding:0 4px;border-radius:8px;margin-left:2px;vertical-align:middle;">{{ $conv->threads_count }}</span>
                                        @endif
                                    </div>
                                    <div style="font-size:11px;color:#aaa;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $conv->customer_email }}</div>
                                </td>
                                <td>
                                    <div style="font-size:13px;font-weight:600;color:#333;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        @if($conv->has_attachments)<i class="glyphicon glyphicon-paperclip" style="color:#bbb;font-size:11px;margin-right:3px;"></i>@endif
                                        {{ $conv->getSubject() }}
                                    </div>
                                    <div style="font-size:12px;color:#aaa;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px;">{{ $conv->preview ?: '' }}</div>
                                </td>
                                <td style="font-size:12px;color:#666;">
                                    @if($conv->user_id && $conv->user)
                                        {{ $conv->user->getFullName() }}
                                    @else
                                        <span style="color:#ccc;">—</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span style="display:inline-block;padding:2px 7px;border-radius:3px;font-size:10px;font-weight:700;color:#fff;background:{{ $statusColor }};white-space:nowrap;">
                                        {{ ucfirst($statusName) }}
                                    </span>
                                </td>
                                <td style="text-align:center;font-size:12px;color:#bbb;">#{{ $conv->number }}</td>
                                <td style="text-align:right;font-size:12px;color:#888;white-space:nowrap;">
                                    @if($lastReply)
                                        @if($lastReply->isToday()) {{ $lastReply->format('g:i A') }}
                                        @elseif($lastReply->isYesterday()) Yesterday
                                        @elseif($lastReply->year === now()->year) {{ $lastReply->format('M j') }}
                                        @else {{ $lastReply->format('M j, Y') }}
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;padding:0 2px;">
                <div style="font-size:12px;color:#7a8da0;">
                    <strong>{{ number_format($conversations->total()) }}</strong> conversations
                    &nbsp;&middot;&nbsp; {{ $conversations->firstItem() }}–{{ $conversations->lastItem() }}
                </div>
                @if($conversations->hasPages())
                    @php $pp = array_filter(['status' => $statusFilter, 'mailbox' => $mailboxFilter, 'q' => $search]); @endphp
                    <div style="display:flex;gap:3px;align-items:center;">
                        @if(!$conversations->onFirstPage())
                            <a href="{{ $conversations->appends($pp)->previousPageUrl() }}" class="btn btn-default btn-xs"><i class="glyphicon glyphicon-chevron-left"></i></a>
                        @endif
                        <span style="padding:2px 10px;font-size:12px;color:#555;">{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
                        @if($conversations->hasMorePages())
                            <a href="{{ $conversations->appends($pp)->nextPageUrl() }}" class="btn btn-default btn-xs"><i class="glyphicon glyphicon-chevron-right"></i></a>
                        @endif
                    </div>
                @endif
            </div>

        @else
            <div style="text-align:center;padding:70px 20px;">
                <i class="glyphicon glyphicon-inbox" style="font-size:44px;color:#ddd;display:block;margin-bottom:14px;"></i>
                @if($search)
                    <p style="font-size:15px;margin-bottom:10px;color:#999;">No conversations for "<strong>{{ $search }}</strong>"</p>
                    <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mailboxFilter])) }}" class="btn btn-default btn-sm">Clear Search</a>
                @else
                    <p style="font-size:15px;color:#999;">Nothing here.</p>
                @endif
            </div>
        @endif

    </div>{{-- /mi-main --}}
</div>{{-- /mi-layout --}}

@endsection

@section('javascript')
jQuery(document).on('click', '.mi-table tbody tr[data-href]', function(e) {
    if (jQuery(e.target).closest('a, button, input, select').length) return;
    window.location.href = jQuery(this).data('href');
});
@endsection
