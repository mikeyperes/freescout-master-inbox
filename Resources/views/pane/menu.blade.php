{{-- In FreeScout's menu of a ticket: the page of its own, the attention flag, and what other modules offer on a ticket of the list. --}}
@if ($ticket && !$readonly)
    <li><a href="{{ url('/conversation/'.$conversation->id) }}" target="_top" data-mi-whole><i class="glyphicon glyphicon-new-window"></i> {{ __('Open the full ticket') }}</a></li>
    @if ($ticket->mi_needs_attention)
        <li><a href="#" role="button" data-mi-hide-flag="{{ route('master_inbox.hide_needs_attention', ['conversation_id' => $ticket->id]) }}"><i class="glyphicon glyphicon-flag"></i> {{ __('Hide the attention flag for 5 days') }}</a></li>
    @endif
    @foreach ($added as $action)
        <li>
            <form method="post" action="{{ $action['url'] }}">
                {{ csrf_field() }}
                <button><i class="glyphicon glyphicon-ok"></i> {{ $action['label'] }}</button>
            </form>
        </li>
    @endforeach
@endif
