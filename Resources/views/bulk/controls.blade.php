{{-- Only the chosen operation's target is enabled, keeping extension posts independent. --}}
<div class="mi-field">
    <select class="form-control input-sm" aria-label="{{ __('Bulk action') }}" data-mi-operation>
        <option value="">{{ __('Choose action') }}</option>
        <option value="assign">{{ __('Assign') }}</option>
        <option value="close">{{ __('Close') }}</option>
        <option value="reopen">{{ __('Reopen') }}</option>
        <option value="move">{{ __('Move to mailbox') }}</option>
        <option value="spam">{{ __('Mark as spam') }}</option>
    </select>
</div>
<div class="mi-field hidden" data-mi-target="assign">
    <select class="form-control input-sm" aria-label="{{ __('Assign to') }}" data-mi-assignee>
        <option value="">{{ __('Choose assignee') }}</option>
        @foreach ($action['staff'] as $person)
            <option value="{{ $person->id }}">{{ $person->getFullName() }}</option>
        @endforeach
    </select>
</div>
<div class="mi-field hidden" data-mi-target="move">
    <select class="form-control input-sm" aria-label="{{ __('Move to mailbox') }}" data-mi-destination>
        <option value="">{{ __('Choose mailbox') }}</option>
        @foreach ($action['destinations'] as $target)
            <option value="{{ $target->id }}">{{ $target->name }}</option>
        @endforeach
    </select>
</div>
<button type="button" class="btn btn-primary btn-sm" disabled data-mi-apply="{{ route('master_inbox.bulk', $params) }}"
    data-done="{{ __('Done') }}" data-refused="{{ __('Refused') }}" data-failed="{{ __('Failed') }}"
    data-error="{{ __('Could not confirm the changes. Reload before trying again.') }}">{{ __('Apply') }}</button>
<div class="mi-bulk-answer hidden" role="status" data-mi-answer>
    <ul></ul>
    <button type="button" class="btn btn-primary btn-sm" data-mi-reload>{{ __('Back to the list') }}</button>
</div>
