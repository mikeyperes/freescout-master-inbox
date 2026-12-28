{{-- Reveal these real buttons only on the keyboard-selected row. --}}
<span class="hidden" data-mi-quick="{{ route('master_inbox.quick', ['id' => $ticket->id] + $params) }}">
    <button type="button" class="btn btn-default btn-xs" data-mi-key="mine"><i class="glyphicon glyphicon-user" aria-hidden="true"></i> {{ __('Assign to me') }}</button>
    <button type="button" class="btn btn-default btn-xs" data-mi-key="close"><i class="glyphicon glyphicon-ok" aria-hidden="true"></i> {{ __('Close') }}</button>
</span>
