{{-- One ticket. Who and when, the subject, a line of its text, then its mailbox, state and tags, with the assigned person at the end. --}}
@php
    use Modules\MasterInbox\Screen\Card;
    use Modules\MasterInbox\Screen\Icons;
    $customer = Card::customer($ticket);
    $state = Card::state($ticket);
    $waiting = Card::waiting($ticket);
    $details = Card::details($extensions['columns'], $ticket, $context);
    $number = '#'.$ticket->number;
    $open = in_array(\Modules\MasterInbox\Refresh\Presenter::state($ticket), ['active', 'pending'], true);
    $added = $readonly ? [] : \Eventy::filter('masterinbox.row_actions', [], $ticket, $context);
    $address = $readonly ? null : \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id);
@endphp
<li data-ticket="{{ $ticket->id }}" data-number="{{ $ticket->number }}" data-status="{{ $ticket->status }}" class="mi-card {{ $waiting ? 'mi-waiting' : '' }}" data-stamp="{{ Card::stamp($ticket) }}" @if (\Modules\MasterInbox\Services\Features::enabled('preview')) data-mi-preview="{{ \Modules\MasterInbox\Preview\Address::of($ticket->id, $ticket->folder_id, $status, $context) }}" @endif>
    @if ($waiting)
        <span class="mi-unread" title="{{ __('Waiting on us') }}"><span class="sr-only">{{ __('Waiting on us') }}</span></span>
    @endif
    <label class="mi-pick">
        @if ($customer['photo'])
            <img class="mi-face" src="{{ $customer['photo'] }}" alt="">
        @else
            <span class="mi-face {{ $customer['tone'] }}" aria-hidden="true">{{ $customer['initials'] }}</span>
        @endif
        @if ($bulk)
            <input type="checkbox" form="mi-bulk" name="ids[]" value="{{ $ticket->id }}" title="{{ __('Select') }}" aria-label="{{ __('Select ticket :number', ['number' => $ticket->number]) }}">
        @endif
    </label>
    <div class="mi-card-body">
        <div class="mi-card-top">
            <span class="mi-name" title="{{ $customer['name'] }}">{{ $customer['name'] }}</span>
            @if ($ticket->customer_email && $ticket->customer_email !== $customer['name'])
                <span class="mi-address" title="{{ $ticket->customer_email }}">{{ $ticket->customer_email }}</span>
            @endif
            @if ($ticket->threads_count > 1)
                <span class="mi-count" title="{{ __('Messages in this ticket') }}">{{ $ticket->threads_count }}</span>
            @endif
            {!! \Modules\MasterInbox\Screen\Places::show('card_mark', $context, $ticket) !!}
            <span class="mi-gap"></span>
            @if ($ticket->has_attachments)
                <span class="mi-clipped" title="{{ __('Attachments') }}">{!! Icons::svg('paperclip', 'mi-i-s') !!}<span class="sr-only">{{ __('Attachments') }}</span></span>
            @endif
            <span class="mi-num">{{ $number }}</span>
            <time title="{{ \App\User::dateFormat($ticket->mi_last_activity_at) }}">{{ Card::when($ticket->mi_last_activity_at) }}</time>
        </div>
        <div class="mi-card-subject">
            @if ($readonly)
                <span class="mi-subject" title="{{ $ticket->getSubject() }}">{{ $ticket->getSubject() }}</span>
            @else
                <a class="mi-ticket mi-subject" href="{{ $address }}" title="{{ $ticket->getSubject() }}">{{ $ticket->getSubject() }}</a>
            @endif
        </div>
        <div class="mi-text">{{ Card::line($ticket->preview) }}</div>
        @foreach ($details as $detail)
            @if ($detail['long'])
                <div class="mi-text mi-cell-{{ $detail['key'] }}" title="{{ $detail['text'] }}"><b>{{ $detail['label'] }}</b> {{ $detail['text'] }}</div>
            @endif
        @endforeach
        @if (!empty($viewers[$ticket->id]))
            <div class="mi-viewers">{!! Icons::svg('eye', 'mi-i-s') !!}{{ implode(', ', $viewers[$ticket->id]) }}</div>
        @endif
        @if ($status === 'snoozed')
            <div class="mi-until">{!! Icons::svg('clock', 'mi-i-s') !!}{{ __('Until :date', ['date' => \App\User::dateFormat($ticket->mi_until)]) }}</div>
        @endif
        <div class="mi-card-end">
            <div class="mi-chips">
                @if ($ticket->mailbox)
                    <span class="mi-chip mi-box" title="{{ __('Mailbox') }}: {{ $ticket->mailbox->name }}"><span class="mi-dot {{ $tone($ticket->mailbox_id) }}"></span><span class="mi-clip">{{ $ticket->mailbox->name }}</span></span>
                @endif
                <span class="mi-chip mi-state-{{ $state['key'] }}" title="{{ $state['title'] }}">{{ $state['label'] }}</span>
                @if (Card::responded($ticket))
                    <span class="mi-chip mi-says" title="{{ __('Responded, waiting on the customer') }}">{!! Icons::svg('reply', 'mi-i-s') !!}{{ __('Responded') }}</span>
                @endif
                @include('masterinbox::screen.chips')
            </div>
            <span class="mi-chip mi-plus" hidden></span>
            @if ($ticket->user_id && $ticket->user)
                <span class="mi-owner" role="img" title="{{ __('Assigned to :name', ['name' => $ticket->user->getFullName()]) }}" aria-label="{{ __('Assigned to :name', ['name' => $ticket->user->getFullName()]) }}">{{ Card::initials($ticket->user->getFullName()) }}</span>
            @else
                <span class="mi-owner mi-nobody" role="img" title="{{ __('Unassigned') }}" aria-label="{{ __('Unassigned') }}"></span>
            @endif
        </div>
    </div>
    @unless ($readonly)
        <div class="mi-acts">
            @if (isset($actions['mine']) && $ticket->user_id != auth()->id())
                <button type="button" class="mi-ib" data-mi-do="mine" title="{{ __('Assign to me') }}" aria-label="{{ __('Assign to me') }}: {{ $number }}">{!! Icons::svg('user-round-check') !!}</button>
            @endif
            @if (isset($actions['snooze']) && $status === 'snoozed')
                <button type="button" class="mi-ib" data-mi-do="snooze" value="wake" title="{{ __('Unsnooze') }}" aria-label="{{ __('Unsnooze') }}: {{ $number }}">{!! Icons::svg('bell-off') !!}</button>
            @elseif (isset($actions['snooze']))
                <button type="button" class="mi-ib" data-mi-pick="snooze" title="{{ __('Snooze') }}" aria-label="{{ __('Snooze') }}: {{ $number }}">{!! Icons::svg('clock') !!}</button>
            @endif
            @if ($ticket->mi_needs_attention)
                <button type="button" class="mi-ib mi-hide-flag-btn" data-url="{{ route('master_inbox.hide_needs_attention', ['conversation_id' => $ticket->id]) }}" title="{{ __('Hide the attention flag for 5 days') }}" aria-label="{{ __('Hide the attention flag for 5 days') }}: {{ $number }}">{!! Icons::svg('flag') !!}</button>
            @endif
            @if ($open && isset($actions['close']))
                <button type="button" class="mi-ib" data-mi-do="close" title="{{ __('Close') }}" aria-label="{{ __('Close') }}: {{ $number }}">{!! Icons::svg('circle-check') !!}</button>
            @elseif (!$open && isset($actions['reopen']))
                <button type="button" class="mi-ib" data-mi-do="reopen" title="{{ __('Reopen') }}" aria-label="{{ __('Reopen') }}: {{ $number }}">{!! Icons::svg('rotate-ccw') !!}</button>
            @endif
            <button type="button" class="mi-ib" popovertarget="mi-more-{{ $ticket->id }}" title="{{ __('More actions') }}" aria-label="{{ __('More actions') }}: {{ $number }}">{!! Icons::svg('ellipsis-vertical') !!}</button>
            <div class="mi-menu" id="mi-more-{{ $ticket->id }}" popover aria-label="{{ __('More actions') }}">
                <a href="{{ $address }}">{!! Icons::svg('external-link') !!}{{ __('Open the full ticket') }}</a>
                @if (isset($actions['assign']))
                    <button type="button" data-mi-pick="assign">{!! Icons::svg('user-round') !!}{{ __('Assign to…') }}</button>
                @endif
                @if (isset($actions['move']))
                    <button type="button" data-mi-pick="move">{!! Icons::svg('folder-input') !!}{{ __('Move to mailbox…') }}</button>
                @endif
                @if (isset($actions['spam']) && $state['key'] !== 'spam')
                    <button type="button" data-mi-do="spam">{!! Icons::svg('shield-alert') !!}{{ __('Mark as spam') }}</button>
                @endif
                @foreach ($added as $action)
                    <form method="post" action="{{ $action['url'] }}">
                        {{ csrf_field() }}
                        <button>{!! Icons::svg('check') !!}{{ $action['label'] }}</button>
                    </form>
                @endforeach
            </div>
            {!! \Modules\MasterInbox\Screen\Places::show('card_actions', $context, $ticket) !!}
        </div>
    @endunless
</li>
