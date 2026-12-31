{{-- A ticket as the person an administrator looks as may read it: FreeScout's own list of messages, and nothing to write with. --}}
@extends('layouts.app')
@section('title_full', '#'.$conversation->number.' '.$conversation->getSubject())
@section('body_class', 'body-conv mi-read')
@section('content')
<div id="conv-layout">
    <div id="conv-layout-header">
        <div id="conv-toolbar">
            <div class="conv-actions">@action('conversation.action_buttons', $conversation, $mailbox)</div>
            <ul class="conv-info">@action('conversation.convinfo.prepend', $conversation, $mailbox)</ul>
        </div>
        <div id="conv-subject">
            <div class="conv-subj-block"><div class="conv-subjwrap">
                <div class="conv-subjtext"><span>{{ $conversation->getSubject() }}</span></div>
                <div class="conv-numnav"># <strong>{{ $conversation->number }}</strong></div>
            </div></div>
            @php app(\Modules\MasterInbox\Preview\Page::class)->foot($conversation) @endphp
        </div>
    </div>
    <div id="conv-layout-customer">
        <div class="conv-customer-block conv-sidebar-block">
            @if ($customer)
                <div class="customer-data"><span class="customer-name">{{ $customer->getFullName(true) }}</span> <span class="customer-contacts">{{ $conversation->customer_email }}</span></div>
            @endif
        </div>
    </div>
    <div id="conv-layout-main">
        @include('conversations/partials/threads')
    </div>
</div>
@endsection
