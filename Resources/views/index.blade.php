@extends('layouts.app')

@section('title', 'Master Inbox')

@section('content')
<style>
.mi-row { display: flex; align-items: center; border-bottom: 1px solid #f0f0f0; text-decoration: none; color: inherit; transition: background 0.1s; }
.mi-row:hover { background: #f8f9fb !important; text-decoration: none; color: inherit; }
.mi-row:last-child { border-bottom: none; }
</style>
<div style="max-width: 1400px; margin: 0 auto; padding: 15px 20px;">

    {{-- Page Header --}}
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
        <h1 style="margin: 0; font-size: 22px; color: #333; font-weight: 600;">
            <i class="glyphicon glyphicon-th-list" style="color: #2196F3; margin-right: 6px;"></i>
            Master Inbox
            @if($mailboxFilter && $allMailboxes->where('id', (int)$mailboxFilter)->first())
                <span style="font-size: 14px; color: #888; margin-left: 8px;">
                    &mdash; {{ $allMailboxes->where('id', (int)$mailboxFilter)->first()->name }}
                </span>
            @endif
        </h1>

        {{-- Search --}}
        <form method="GET" action="{{ route('master_inbox.index') }}" style="display: flex; gap: 6px;">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if($mailboxFilter)<input type="hidden" name="mailbox" value="{{ $mailboxFilter }}">@endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Search subject, email, #number..."
                   style="padding: 6px 12px; border: 1px solid #ccc; border-radius: 3px; font-size: 13px; width: 280px;">
            <button type="submit" class="btn btn-default btn-sm">
                <i class="glyphicon glyphicon-search"></i>
            </button>
            @if($search)
                <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mailboxFilter])) }}"
                   class="btn btn-default btn-sm" title="Clear search">
                    <i class="glyphicon glyphicon-remove"></i>
                </a>
            @endif
        </form>
    </div>

    {{-- Filter Bar: Status tabs + Mailbox dropdown --}}
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">

        {{-- Status tabs --}}
        <ul class="nav nav-pills" style="margin: 0;">
            @php
                $tabs = [
                    'open'    => ['label' => 'Open',    'icon' => 'inbox'],
                    'active'  => ['label' => 'Active',  'icon' => 'flag'],
                    'pending' => ['label' => 'Pending', 'icon' => 'ok'],
                    'closed'  => ['label' => 'Closed',  'icon' => 'lock'],
                    'spam'    => ['label' => 'Spam',    'icon' => 'ban-circle'],
                    'all'     => ['label' => 'All',     'icon' => 'list'],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                <li @if($statusFilter === $key) class="active" @endif>
                    <a href="{{ route('master_inbox.index', array_filter(['status' => $key, 'mailbox' => $mailboxFilter, 'q' => $search])) }}">
                        <i class="glyphicon glyphicon-{{ $tab['icon'] }}" style="font-size: 11px; margin-right: 2px;"></i>
                        {{ $tab['label'] }}
                        <span class="badge" style="margin-left: 3px;">{{ $statusCounts[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Mailbox filter --}}
        <div class="btn-group">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                <i class="glyphicon glyphicon-inbox"></i>
                @if($mailboxFilter && $allMailboxes->where('id', (int)$mailboxFilter)->first())
                    {{ $allMailboxes->where('id', (int)$mailboxFilter)->first()->name }}
                @else
                    All Mailboxes
                @endif
                <span class="caret"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-right">
                <li @if(!$mailboxFilter) class="active" @endif>
                    <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'q' => $search])) }}">
                        <i class="glyphicon glyphicon-globe" style="margin-right: 4px; color: #999;"></i> All Mailboxes
                    </a>
                </li>
                <li class="divider"></li>
                @foreach($allMailboxes as $mb)
                    <li @if($mailboxFilter == $mb->id) class="active" @endif>
                        <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mb->id, 'q' => $search])) }}">
                            <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background:{{ $mailboxColors[$mb->id] }}; margin-right:6px; vertical-align:middle;"></span>
                            {{ $mb->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Conversation Table --}}
    @if(count($conversations) > 0)
        <div style="border: 1px solid #ddd; border-radius: 4px; background: #fff; overflow: hidden;">

            {{-- Table Header --}}
            <div style="display: flex; background: #f5f7f9; border-bottom: 2px solid #e0e0e0; font-size: 11px; font-weight: 700; color: #8b98a6; text-transform: uppercase; letter-spacing: 0.3px;">
                <div style="width: 120px; padding: 10px 10px; flex-shrink: 0;">Mailbox</div>
                <div style="width: 170px; padding: 10px 8px; flex-shrink: 0;">Customer</div>
                <div style="flex: 1; padding: 10px 8px; min-width: 0;">Subject</div>
                <div style="width: 110px; padding: 10px 8px; flex-shrink: 0;">Assigned</div>
                <div style="width: 72px; padding: 10px 8px; flex-shrink: 0; text-align: center;">Status</div>
                <div style="width: 60px; padding: 10px 8px; flex-shrink: 0; text-align: center;">#</div>
                <div style="width: 100px; padding: 10px 8px; flex-shrink: 0; text-align: right;">Last Reply</div>
            </div>

            {{-- Rows --}}
            @foreach($conversations as $conversation)
                @php
                    $statusColors = \App\Conversation::$status_colors;
                    $statusColor = $statusColors[$conversation->status] ?? '#999';
                    $statusName = $conversation->getStatusName();
                    $mbColor = $mailboxColors[$conversation->mailbox_id] ?? '#999';
                    $mbName = $conversation->mailbox ? $conversation->mailbox->name : '—';
                    $isUnread = false; // could enhance later
                    $lastReply = $conversation->last_reply_at ?: $conversation->created_at;
                @endphp
                <a href="{{ $conversation->url() }}" class="mi-row">

                    {{-- Mailbox --}}
                    <div style="width: 120px; padding: 10px 10px; flex-shrink: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
                        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:{{ $mbColor }}; margin-right:5px; vertical-align:middle;"></span>
                        <span style="font-size: 12px; color: #555;" title="{{ $mbName }}">{{ $mbName }}</span>
                    </div>

                    {{-- Customer --}}
                    <div style="width: 170px; padding: 10px 8px; flex-shrink: 0; overflow: hidden;">
                        <div style="font-size: 13px; font-weight: 600; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            @if($conversation->customer)
                                {{ $conversation->customer->getFullName(true) }}
                            @endif
                            @if($conversation->threads_count > 1)
                                <span style="display:inline-block; background:#e0e0e0; color:#666; font-size:10px; font-weight:700; padding:0 5px; border-radius:8px; margin-left:3px; vertical-align:middle;">{{ $conversation->threads_count }}</span>
                            @endif
                        </div>
                        <div style="font-size: 11px; color: #aaa; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $conversation->customer_email }}
                        </div>
                    </div>

                    {{-- Subject + Preview --}}
                    <div style="flex: 1; padding: 10px 8px; min-width: 0; overflow: hidden;">
                        <div style="font-size: 13px; font-weight: 600; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            @if($conversation->has_attachments)
                                <i class="glyphicon glyphicon-paperclip" style="color:#93a1af; font-size:11px; margin-right:3px;"></i>
                            @endif
                            {{ $conversation->getSubject() }}
                        </div>
                        <div style="font-size: 12px; color: #93a1af; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px;">
                            {{ $conversation->preview ?: ' ' }}
                        </div>
                    </div>

                    {{-- Assigned --}}
                    <div style="width: 110px; padding: 10px 8px; flex-shrink: 0; font-size: 12px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
                        @if($conversation->user_id && $conversation->user)
                            <span style="color: #555;">{{ $conversation->user->getFullName() }}</span>
                        @else
                            <span style="color: #ccc;">Unassigned</span>
                        @endif
                    </div>

                    {{-- Status --}}
                    <div style="width: 72px; padding: 10px 8px; flex-shrink: 0; text-align: center;">
                        <span style="display:inline-block; padding:2px 8px; border-radius:3px; font-size:10px; font-weight:700; color:#fff; background:{{ $statusColor }}; white-space:nowrap;">
                            {{ ucfirst($statusName) }}
                        </span>
                    </div>

                    {{-- Number --}}
                    <div style="width: 60px; padding: 10px 8px; flex-shrink: 0; text-align: center; font-size: 12px; color: #93a1af;">
                        #{{ $conversation->number }}
                    </div>

                    {{-- Last Reply --}}
                    <div style="width: 100px; padding: 10px 8px; flex-shrink: 0; text-align: right; font-size: 12px; color: #777; white-space: nowrap;">
                        @if($lastReply)
                            @if($lastReply->isToday())
                                {{ $lastReply->format('g:i A') }}
                            @elseif($lastReply->isYesterday())
                                Yesterday
                            @elseif($lastReply->year === now()->year)
                                {{ $lastReply->format('M j') }}
                            @else
                                {{ $lastReply->format('M j, Y') }}
                            @endif
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Footer: counts + pagination --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 12px; padding: 0 4px;">
            <div style="font-size: 13px; color: #7a8da0;">
                <strong>{{ $conversations->total() }}</strong> conversations
                &nbsp;&middot;&nbsp;
                showing <strong>{{ $conversations->firstItem() }}</strong>&ndash;<strong>{{ $conversations->lastItem() }}</strong>
            </div>

            @if($conversations->hasPages())
                @php
                    $paginationParams = array_filter([
                        'status'  => $statusFilter,
                        'mailbox' => $mailboxFilter,
                        'q'       => $search,
                    ]);
                @endphp
                <div style="display: flex; gap: 4px; align-items: center;">
                    @if(!$conversations->onFirstPage())
                        <a href="{{ $conversations->appends($paginationParams)->url(1) }}"
                           class="btn btn-default btn-sm" title="First page">
                            <i class="glyphicon glyphicon-backward"></i>
                        </a>
                        <a href="{{ $conversations->appends($paginationParams)->previousPageUrl() }}"
                           class="btn btn-default btn-sm" title="Previous page">
                            <i class="glyphicon glyphicon-triangle-left"></i>
                        </a>
                    @endif

                    <span style="padding: 4px 10px; font-size: 12px; color: #555;">
                        Page {{ $conversations->currentPage() }} of {{ $conversations->lastPage() }}
                    </span>

                    @if($conversations->hasMorePages())
                        <a href="{{ $conversations->appends($paginationParams)->nextPageUrl() }}"
                           class="btn btn-default btn-sm" title="Next page">
                            <i class="glyphicon glyphicon-triangle-right"></i>
                        </a>
                        <a href="{{ $conversations->appends($paginationParams)->url($conversations->lastPage()) }}"
                           class="btn btn-default btn-sm" title="Last page">
                            <i class="glyphicon glyphicon-forward"></i>
                        </a>
                    @endif
                </div>
            @endif
        </div>

    @else
        {{-- Empty state --}}
        <div style="text-align: center; padding: 60px 20px; color: #999;">
            <i class="glyphicon glyphicon-inbox" style="font-size: 48px; color: #ddd; display: block; margin-bottom: 15px;"></i>
            @if($search)
                <p style="font-size: 16px; margin-bottom: 8px;">No conversations found for "<strong>{{ $search }}</strong>"</p>
                <a href="{{ route('master_inbox.index', array_filter(['status' => $statusFilter, 'mailbox' => $mailboxFilter])) }}"
                   class="btn btn-default">Clear Search</a>
            @else
                <p style="font-size: 16px;">No {{ $statusFilter !== 'all' ? $statusFilter : '' }} conversations found.</p>
            @endif
        </div>
    @endif
</div>
@endsection
