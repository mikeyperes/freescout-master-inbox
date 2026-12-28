{{-- Display escaped text, never remote images or executable email markup. Newest first, each with who wrote it. --}}
@php $kinds = [\App\Thread::TYPE_CUSTOMER => 'customer', \App\Thread::TYPE_NOTE => 'note']; @endphp
@foreach ($messages as $message)
    @php $person = $message->getPerson(); @endphp
    <article class="mi-message mi-message-{{ $kinds[$message->type] ?? 'staff' }}">
        <div class="panel-heading">
            <strong>{{ $person ? $person->getFullName(true) : ucfirst(__($message->getTypeName())) }}</strong>
            @if ($person)
                <span class="mi-kind">{{ ucfirst(__($message->getTypeName())) }}</span>
            @endif
            <time>{{ \App\User::dateFormat($message->created_at) }}</time>
        </div>
        <div class="text-wrap-break">{!! nl2br(e(preg_replace('/\n\s*\n\s*\n+/', "\n\n", trim($message->getBodyAsText())))) !!}</div>
    </article>
@endforeach
@if ($older)
    <button type="button" class="btn btn-default btn-sm mi-older" data-mi-older="{{ route('master_inbox.preview', ['id' => $ticket->id, 'before' => $older, 'view_as' => $context['view_as_id']]) }}">{{ __('Older messages') }}</button>
@endif
