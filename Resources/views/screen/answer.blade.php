{{-- A reply to the customer or a note for staff. Closed it is one line, and only the button "Send reply" ever sends. --}}
@php $replies = (bool)$ticket->customer_email; $name = $customer['name']; @endphp
<form class="mi-write" method="post" action="{{ route('master_inbox.preview.change', ['id' => $ticket->id]) }}" data-mode="{{ $replies ? 'reply' : 'note' }}">
    {{ csrf_field() }}
    <input type="hidden" name="revision" value="{{ $revision }}">
    <span class="mi-face mi-face-m {{ \Modules\MasterInbox\Refresh\Presenter::tone(auth()->id()) }}" aria-hidden="true">{{ \Modules\MasterInbox\Screen\Card::initials(auth()->user()->getFullName()) }}</span>
    <div class="mi-write-box">
        <div class="mi-write-more">
            <div class="mi-choice" role="group" aria-label="{{ __('Reply or internal note') }}">
                @if ($replies)
                    <button type="button" data-mi-write="reply" aria-pressed="true">{{ __('Reply') }}</button>
                @endif
                <button type="button" data-mi-write="note" aria-pressed="{{ $replies ? 'false' : 'true' }}">{{ __('Note') }}</button>
            </div>
            <p class="mi-to mi-for-reply">
                @if ($replies)
                    <span>{{ __('To') }}</span> {{ $ticket->customer_email }}
                @endif
                @if ($cc)
                    <span>{{ __('Cc') }}</span> {{ implode(', ', $cc) }}
                @endif
            </p>
            <p class="mi-to mi-for-note">{{ __('Only staff can read a note.') }}</p>
        </div>
        <label class="sr-only" for="mi-message">{{ __('Reply or internal note') }}</label>
        <textarea class="form-control" id="mi-message" name="body" rows="1" data-reply="{{ __('Reply to :name…', ['name' => $name]) }}" data-note="{{ __('Write a note only staff can read…') }}" placeholder="{{ $replies ? __('Reply to :name…', ['name' => $name]) : __('Write a note only staff can read…') }}"></textarea>
        <div class="mi-write-more mi-send">
            <p class="mi-write-error hidden" role="alert">{{ __('Could not confirm the action. Check the ticket before trying again.') }}</p>
            {!! \Modules\MasterInbox\Screen\Places::show('compose_actions', $context, $ticket) !!}
            <button type="button" class="btn btn-default btn-sm" data-mi-cancel>{{ __('Cancel') }}</button>
            <button type="button" class="btn btn-primary btn-sm mi-for-note" data-mi-say="note">{{ __('Add note') }}</button>
            @if ($replies)
                <button type="button" class="btn btn-primary btn-sm mi-for-reply" data-mi-say="reply">{{ __('Send reply') }}</button>
            @endif
        </div>
    </div>
</form>
