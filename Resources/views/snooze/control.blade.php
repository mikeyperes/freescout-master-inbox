{{-- A local date in the existing row action slot. A visible span means the date is being chosen, which pauses the refresh. --}}
<form class="mi-snooze" method="post" action="{{ route('master_inbox.snooze', ['id' => $ticket->id]) }}" data-error="{{ __('Choose a future time and check access.') }}">
    {{ csrf_field() }}
    @if ($status === 'snoozed')
        <input type="hidden" name="until" value="wake">
        <small class="mi-until"><i class="glyphicon glyphicon-time" aria-hidden="true"></i> {{ __('Until :date', ['date' => \App\User::dateFormat($ticket->mi_until)]) }}</small>
        <button class="btn btn-default btn-xs">{{ __('Unsnooze') }}</button>
    @else
        <button type="button" class="btn btn-default btn-xs" data-mi-snooze><i class="glyphicon glyphicon-time" aria-hidden="true"></i> {{ __('Snooze') }}</button>
        <span class="mi-when hidden">
            <input type="datetime-local" class="form-control" name="until" aria-label="{{ __('Snooze until') }}" required>
            <button class="btn btn-primary btn-xs">{{ __('Apply') }}</button>
        </span>
    @endif
</form>
