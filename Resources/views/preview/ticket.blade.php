{{-- The panel interior uses FreeScout's stock controls. --}}
<button type="button" class="close" data-mi-dismiss aria-label="{{ __('Close preview') }}">&times;</button>
<h3 class="text-wrap-break">#{{ $ticket->number }} {{ $ticket->getSubject() }}</h3>
@unless ($readonly)
    <p><a href="{{ \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id) }}">{{ __('Open ticket') }}</a></p>
    <form method="post" action="{{ route('master_inbox.preview.change', ['id' => $ticket->id]) }}">
        {{ csrf_field() }}
        <input type="hidden" name="revision" value="{{ $revision }}">
        <label for="mi-owner">{{ __('Assignee') }}</label>
        <select class="form-control" id="mi-owner" name="assignee">
            <option value="">{{ __('Choose assignee') }}</option>
            @foreach ($staff as $person)
                <option value="{{ $person->id }}" {{ $ticket->user_id == $person->id ? 'selected' : '' }}>{{ $person->getFullName() }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn-default btn-sm" data-mi-do="assign">{{ __('Assign') }}</button>
        <label for="mi-status">{{ __('Status') }}</label>
        <select class="form-control" id="mi-status" name="status">
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" {{ $ticket->status == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn-default btn-sm" data-mi-do="status">{{ __('Change status') }}</button>
        <p class="text-wrap-break">{{ __('To') }} {{ $ticket->customer_email }}</p>
        @if ($cc)
            <p class="text-wrap-break">{{ __('Cc') }} {{ implode(', ', $cc) }}</p>
        @endif
        <label for="mi-message">{{ __('Reply or internal note') }}</label>
        <textarea class="form-control" id="mi-message" name="body" rows="5"></textarea>
        @if ($ticket->customer_email)
            <button type="button" class="btn btn-primary btn-sm" data-mi-do="reply">{{ __('Send reply') }}</button>
        @endif
        <button type="button" class="btn btn-default btn-sm" data-mi-do="note">{{ __('Add note') }}</button>
        <p class="alert alert-danger hidden" role="alert">{{ __('Could not confirm the action. Check the ticket before trying again.') }}</p>
    </form>
@endunless
@include('masterinbox::preview.history')
