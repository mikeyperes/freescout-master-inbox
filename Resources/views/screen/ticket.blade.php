{{-- One open ticket: its actions, what it is, its messages, and the box for an answer that always stays in view. --}}
@php
    use Modules\MasterInbox\Refresh\Presenter;
    use Modules\MasterInbox\Screen\Card;
    use Modules\MasterInbox\Screen\Icons;
    use Modules\MasterInbox\Screen\Places;
    use Modules\MasterInbox\Services\Features;
    $customer = Card::customer($ticket);
    $state = Presenter::state($ticket);
    $open = in_array($state, ['active', 'pending'], true);
    $owner = $ticket->user_id && $ticket->user ? $ticket->user->getFullName() : '';
    $address = $readonly ? null : \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id);
    $forward = $address ? $address.'#mi-forward' : null;
@endphp
<div class="mi-open" data-mi-open="{{ $ticket->id }}" data-stamp="{{ Card::stamp($ticket) }}" @if (!$readonly) data-assignable="{{ json_encode($staff->pluck('id')) }}" @endif>
    <div class="mi-bar mi-pane-bar" role="group" aria-label="{{ __('Ticket actions') }}">
        <button type="button" class="mi-ib mi-only-phone" data-mi-dismiss title="{{ __('Back to the list') }}" aria-label="{{ __('Back to the list') }}">{!! Icons::svg('arrow-left') !!}</button>
        @unless ($readonly)
            <div class="mi-only-wide mi-answers">
                @if ($ticket->customer_email)
                    <button type="button" class="mi-ib" data-mi-write="reply" title="{{ __('Reply') }}">{!! Icons::svg('reply') !!}<span>{{ __('Reply') }}</span></button>
                @endif
                <button type="button" class="mi-ib" data-mi-write="note" title="{{ __('Write a note') }}">{!! Icons::svg('sticky-note') !!}<span>{{ __('Note') }}</span></button>
                <a class="mi-ib" href="{{ $forward }}" title="{{ __('Forward from the full ticket') }}">{!! Icons::svg('forward') !!}<span>{{ __('Forward') }}</span></a>
            </div>
            <span class="mi-gap"></span>
            <div class="mi-labelled">
                @if ($open)
                    <button type="button" class="mi-ib" data-mi-do="close" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">{!! Icons::svg('circle-check') !!}<span>{{ __('Close') }}</span></button>
                @else
                    <button type="button" class="mi-ib" data-mi-do="reopen" title="{{ __('Reopen') }}" aria-label="{{ __('Reopen') }}">{!! Icons::svg('rotate-ccw') !!}<span>{{ __('Reopen') }}</span></button>
                @endif
                @if (Features::enabled('bulk'))
                    <button type="button" class="mi-ib" data-mi-pick="move" title="{{ __('Move to mailbox…') }}" aria-label="{{ __('Move to mailbox…') }}">{!! Icons::svg('folder-input') !!}<span>{{ __('Move') }}</span></button>
                @endif
                <button type="button" class="mi-ib" data-mi-pick="assign" title="{{ __('Assign to…') }}" aria-label="{{ __('Assign to…') }}">{!! Icons::svg('user-round-check') !!}<span>{{ __('Assign') }}</span></button>
                @if (Features::enabled('snooze'))
                    @if ($asleep)
                        <button type="button" class="mi-ib" data-mi-do="snooze" value="wake" title="{{ __('Unsnooze') }}" aria-label="{{ __('Unsnooze') }}">{!! Icons::svg('bell-off') !!}<span>{{ __('Unsnooze') }}</span></button>
                    @else
                        <button type="button" class="mi-ib" data-mi-pick="snooze" title="{{ __('Snooze') }}" aria-label="{{ __('Snooze') }}">{!! Icons::svg('clock') !!}<span>{{ __('Snooze') }}</span></button>
                    @endif
                @endif
                @if ($state !== 'spam')
                    <button type="button" class="mi-ib mi-ib-spam" data-mi-do="spam" title="{{ __('Mark as spam') }}" aria-label="{{ __('Mark as spam') }}">{!! Icons::svg('shield-alert') !!}<span>{{ __('Spam') }}</span></button>
                @endif
                <a class="mi-ib mi-only-wide" href="{{ $address }}" title="{{ __('Open the full ticket') }}" aria-label="{{ __('Open the full ticket') }}">{!! Icons::svg('external-link') !!}</a>
                {!! Places::show('pane_actions', $context, $ticket) !!}
                <button type="button" class="mi-ib" popovertarget="mi-more-open" title="{{ __('More actions') }}" aria-label="{{ __('More actions') }}">{!! Icons::svg('ellipsis-vertical') !!}<span>{{ __('More') }}</span></button>
                <div class="mi-menu" id="mi-more-open" popover aria-label="{{ __('More actions') }}">
                    <a href="{{ $address }}">{!! Icons::svg('external-link') !!}{{ __('Open the full ticket') }}</a>
                    <a href="{{ $forward }}">{!! Icons::svg('forward') !!}{{ __('Forward') }}</a>
                    @foreach ($added as $action)
                        <form method="post" action="{{ $action['url'] }}">
                            {{ csrf_field() }}
                            <button>{!! Icons::svg('check') !!}{{ $action['label'] }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endunless
    </div>
    <div class="mi-messages" tabindex="0" role="region" aria-label="{{ __('Messages') }}">
        <header class="mi-peek-head">
            <h2>{{ $ticket->getSubject() }}</h2>
            <div class="mi-peek-chips">
                <span class="mi-num">#{{ $ticket->number }}</span>
                @if ($ticket->mailbox)
                    <span class="mi-chip mi-box"><span class="mi-dot {{ Presenter::tone($ticket->mailbox_id) }}"></span>{{ $ticket->mailbox->name }}</span>
                @endif
                @if ($readonly)
                    <span class="mi-chip mi-state-{{ $state }}">{{ ucfirst($ticket->getStatusName()) }}</span>
                    <span class="mi-chip">{{ $owner ?: __('Unassigned') }}</span>
                @else
                    <button type="button" class="mi-chip mi-state-{{ $state }}" popovertarget="mi-status" title="{{ __('Change status') }}">{{ ucfirst($ticket->getStatusName()) }}{!! Icons::svg('chevron-down', 'mi-i-s') !!}</button>
                    <div class="mi-menu" id="mi-status" popover aria-label="{{ __('Status') }}">
                        <p class="mi-menu-title">{{ __('Status') }}</p>
                        @foreach ($statuses as $value => $label)
                            <button type="button" data-mi-do="status" value="{{ $value }}" class="{{ $ticket->status == $value ? 'mi-on' : '' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <button type="button" class="mi-chip" data-mi-pick="assign" title="{{ __('Assign to…') }}">@if ($owner)<span class="mi-owner" aria-hidden="true">{{ Card::initials($owner) }}</span>@endif{{ $owner ?: __('Unassigned') }}{!! Icons::svg('chevron-down', 'mi-i-s') !!}</button>
                @endif
                @include('masterinbox::screen.chips', ['whole' => true])
                @if ($asleep)
                    <span class="mi-chip">{!! Icons::svg('clock', 'mi-i-s') !!}{{ __('Until :date', ['date' => \App\User::dateFormat($asleep)]) }}</span>
                @endif
            </div>
        </header>
        <button type="button" class="mi-news hidden" data-mi-again>{{ __('This ticket has changed. Show the latest.') }}</button>
        @include('masterinbox::screen.messages')
    </div>
    @unless ($readonly)
        @include('masterinbox::screen.answer')
        <nav class="mi-pane-foot mi-only-phone" aria-label="{{ __('Answer and move on') }}">
            <button type="button" class="mi-ib" data-mi-step="-1">{!! Icons::svg('chevron-left') !!}<span>{{ __('Prev') }}</span></button>
            @if ($ticket->customer_email)
                <button type="button" class="mi-ib" data-mi-write="reply">{!! Icons::svg('reply') !!}<span>{{ __('Reply') }}</span></button>
            @endif
            <button type="button" class="mi-ib" data-mi-write="note">{!! Icons::svg('sticky-note') !!}<span>{{ __('Note') }}</span></button>
            <a class="mi-ib" href="{{ $forward }}">{!! Icons::svg('forward') !!}<span>{{ __('Forward') }}</span></a>
            <button type="button" class="mi-ib" data-mi-step="1">{!! Icons::svg('chevron-right') !!}<span>{{ __('Next') }}</span></button>
        </nav>
    @endunless
</div>
