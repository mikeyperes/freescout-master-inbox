{{-- One ticket beside the list: what it is, who has it, its messages, and the reply box that always stays in view. --}}
@php
    $state = \Modules\MasterInbox\Refresh\Presenter::state($ticket);
    $name = $ticket->customer ? $ticket->customer->getFullName(true) : '';
@endphp
<header class="mi-peek-head">
    <div class="mi-peek-top">
        <span class="mi-pill mi-state-{{ $state }}">{{ ucfirst($ticket->getStatusName()) }}</span>
        <span class="mi-peek-from">#{{ $ticket->number }} @if ($ticket->mailbox)<span class="mi-dot {{ \Modules\MasterInbox\Refresh\Presenter::tone($ticket->mailbox_id) }}"></span>{{ $ticket->mailbox->name }}@endif</span>
        @unless ($readonly)
            <a class="btn btn-default btn-sm" href="{{ \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id) }}">{{ __('Open ticket') }}</a>
        @endunless
        <button type="button" class="btn btn-default btn-sm mi-peek-close" data-mi-dismiss aria-label="{{ __('Close preview') }}">&times;</button>
    </div>
    <h3 class="text-wrap-break">{{ $ticket->getSubject() }}</h3>
    <p class="mi-peek-who">@if ($name && $name !== $ticket->customer_email)<strong>{{ $name }}</strong> @endif<span class="mi-soft">{{ $ticket->customer_email }}</span></p>
</header>
@unless ($readonly)
    {{-- One form around the messages, so changing the assignee or status still notices unsent text. --}}
    <form class="mi-peek-form" method="post" action="{{ route('master_inbox.preview.change', ['id' => $ticket->id]) }}">
        {{ csrf_field() }}
        <input type="hidden" name="revision" value="{{ $revision }}">
        <div class="mi-peek-set">
            <div>
                <label for="mi-owner">{{ __('Assignee') }}</label>
                <div class="mi-join">
                    <select class="form-control" id="mi-owner" name="assignee">
                        <option value="">{{ __('Choose assignee') }}</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->id }}" {{ $ticket->user_id == $person->id ? 'selected' : '' }}>{{ $person->getFullName() }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-default btn-sm" data-mi-do="assign">{{ __('Assign') }}</button>
                </div>
            </div>
            <div>
                <label for="mi-status">{{ __('Status') }}</label>
                <div class="mi-join">
                    <select class="form-control" id="mi-status" name="status">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" {{ $ticket->status == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-default btn-sm" data-mi-do="status" aria-label="{{ __('Change status') }}">{{ __('Change') }}</button>
                </div>
            </div>
        </div>
@endunless
<div class="mi-messages" tabindex="0" role="region" aria-label="{{ __('Messages') }}">
    @include('masterinbox::preview.history')
</div>
@unless ($readonly)
        <div class="mi-compose">
            <p class="mi-compose-to text-wrap-break">
                @if ($ticket->customer_email)
                    <span>{{ __('To') }}</span> {{ $ticket->customer_email }}
                @endif
                @if ($cc)
                    <span>{{ __('Cc') }}</span> {{ implode(', ', $cc) }}
                @endif
            </p>
            <label class="sr-only" for="mi-message">{{ __('Reply or internal note') }}</label>
            <textarea class="form-control" id="mi-message" name="body" rows="4" placeholder="{{ __('Write a reply to the customer, or a note only staff can read') }}"></textarea>
            <p class="alert alert-danger hidden" role="alert">{{ __('Could not confirm the action. Check the ticket before trying again.') }}</p>
            <div class="mi-send">
                <button type="button" class="btn btn-default" data-mi-do="note">{{ __('Add note') }}</button>
                @if ($ticket->customer_email)
                    <button type="button" class="btn btn-primary" data-mi-do="reply">{{ __('Send reply') }}</button>
                @endif
            </div>
        </div>
    </form>
@endunless
