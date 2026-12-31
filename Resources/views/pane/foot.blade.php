{{-- What the inbox's script reads, the notice of a change made elsewhere, the line that opens an answer, and the bar at the foot of a phone. --}}
@php
    use Modules\MasterInbox\Screen\Card;
    use Modules\MasterInbox\Screen\Icons;
    $me = auth()->user();
@endphp
<div id="mi-ticket" hidden data-ticket="{{ $conversation->id }}" data-stamp="{{ $ticket ? Card::stamp($ticket) : '' }}"
    data-next="{{ \App\MailboxUser::AFTER_SEND_NEXT }}" data-more="{{ __('More') }}" data-assignable="{{ $readonly ? '[]' : json_encode($conversation->mailbox->usersAssignable(false)->pluck('id')) }}"></div>
{!! Icons::sheet() !!}
<button type="button" class="mi-news" data-mi-again hidden>{{ __('This ticket has changed. Show the latest.') }}</button>
@unless ($readonly)
    <div class="mi-answer-line">
        <span class="mi-face {{ \Modules\MasterInbox\Refresh\Presenter::tone($me->id) }}" aria-hidden="true">{{ Card::initials($me->getFullName()) }}</span>
        <button type="button" data-mi-write="{{ $conversation->customer_email ? 'reply' : 'note' }}">{{ $conversation->customer_email ? __('Reply to :name…', ['name' => $customer['name']]) : __('Write a note only staff can read…') }}</button>
    </div>
    <nav class="mi-foot-bar" aria-label="{{ __('Answer and move on') }}">
        <button type="button" class="mi-ib" data-mi-step="-1">{!! Icons::svg('chevron-left') !!}<span>{{ __('Prev') }}</span></button>
        @if ($conversation->customer_email)
            <button type="button" class="mi-ib" data-mi-write="reply">{!! Icons::svg('reply') !!}<span>{{ __('Reply') }}</span></button>
        @endif
        <button type="button" class="mi-ib" data-mi-write="note">{!! Icons::svg('sticky-note') !!}<span>{{ __('Note') }}</span></button>
        <button type="button" class="mi-ib" data-mi-write="forward">{!! Icons::svg('forward') !!}<span>{{ __('Forward') }}</span></button>
        <button type="button" class="mi-ib" data-mi-step="1">{!! Icons::svg('chevron-right') !!}<span>{{ __('Next') }}</span></button>
    </nav>
@endunless
