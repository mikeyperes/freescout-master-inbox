{{-- Display escaped text, never remote images or executable email markup. --}}
@foreach ($messages as $message)
    <div class="panel panel-default">
        <div class="panel-heading">{{ ucfirst(__($message->getTypeName())) }} · {{ \App\User::dateFormat($message->created_at) }}</div>
        <div class="panel-body text-wrap-break">{!! nl2br(e($message->getBodyAsText())) !!}</div>
    </div>
@endforeach
@if ($older)
    <button type="button" class="btn btn-default btn-sm" data-mi-older="{{ route('master_inbox.preview', ['id' => $ticket->id, 'before' => $older, 'view_as' => $context['view_as_id']]) }}">{{ __('Older messages') }}</button>
@endif
