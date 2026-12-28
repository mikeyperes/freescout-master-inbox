{{-- A local date in the existing row action slot. --}}
<form class="mi-snooze" method="post" action="{{ route('master_inbox.snooze', ['id' => $ticket->id]) }}" data-error="{{ __('Choose a future time and check access.') }}">
    {{ csrf_field() }}
    @if ($status === 'snoozed')
        <input type="hidden" name="until" value="wake">
        <small>{{ \App\User::dateFormat($ticket->mi_until) }}</small>
        <button class="btn btn-default btn-xs">{{ __('Unsnooze') }}</button>
    @else
        <button type="button" class="btn btn-default btn-xs" data-mi-snooze>{{ __('Snooze') }}</button>
        <span class="hidden">
            <input type="datetime-local" name="until" aria-label="{{ __('Snooze until') }}" required>
            <button class="btn btn-default btn-xs">{{ __('Apply') }}</button>
        </span>
    @endif
</form>
