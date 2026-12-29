{{-- The messages, newest first and the newest open. Escaped text only, never remote images or executable email markup. --}}
@php
    use Modules\MasterInbox\Screen\Card;
    use Modules\MasterInbox\Screen\Icons;
    $kinds = [\App\Thread::TYPE_CUSTOMER => 'customer', \App\Thread::TYPE_NOTE => 'note'];
@endphp
@foreach ($messages as $message)
    @php
        $person = $message->getPerson();
        $kind = $kinds[$message->type] ?? 'staff';
        $writer = $person ? $person->getFullName(true) : ucfirst(__($message->getTypeName()));
        $text = preg_replace('/\n\s*\n\s*\n+/', "\n\n", trim($message->getBodyAsText()));
        $files = $message->has_attachments ? $message->attachments : collect();
        // Who wrote to whom, as the mail portal says it under the name. A note went to nobody.
        $mailbox = $ticket->mailbox ? $ticket->mailbox->name : '';
        $route = $kind === 'note' ? '' : ($kind === 'customer' ? __(':from to :to', ['from' => $message->from ?: $ticket->customer_email, 'to' => $mailbox])
            : __('to :to', ['to' => implode(', ', $message->getToArray()) ?: $ticket->customer_email]));
    @endphp
    <details class="mi-message mi-message-{{ $kind }}" {{ $loop->first && empty($earlier) ? 'open' : '' }}>
        <summary class="mi-message-head">
            <span class="mi-face mi-face-m {{ $person ? \Modules\MasterInbox\Refresh\Presenter::tone($person->id) : '' }}" aria-hidden="true">{{ Card::initials($writer) }}</span>
            <span class="mi-message-who"><strong>{{ $writer }}</strong> <span class="mi-kind">{{ $kind === 'note' ? __('Note, staff only') : ucfirst(__($message->getTypeName())) }}</span>
                @if ($route !== '')<small class="mi-message-route">{{ $route }}</small>@endif
                <small class="mi-message-line">{{ Card::line($text) }}</small></span>
            @if ($files->count())<span title="{{ __('Attachments') }}">{!! Icons::svg('paperclip', 'mi-i-s') !!}</span>@endif
            <time title="{{ \App\User::dateFormat($message->created_at) }}">{{ \App\User::dateFormat($message->created_at, 'M j, H:i') }}</time>
        </summary>
        <div class="mi-message-text">{!! nl2br(e($text)) !!}</div>
        @if ($files->count())
            <p class="mi-files-count">{!! Icons::svg('paperclip', 'mi-i-s') !!}{{ __($files->count() === 1 ? ':count attachment' : ':count attachments', ['count' => $files->count()]) }} <small>{{ \App\Attachment::formatBytes($files->sum('size')) }}</small></p>
            <ul class="mi-files" aria-label="{{ __('Attachments') }}">
                @foreach ($files as $file)
                    <li><a href="{{ $file->url() }}" target="_blank" rel="noopener" title="{{ $file->file_name }}">{!! Icons::svg('file-text') !!}<span><span class="mi-clip">{{ $file->file_name }}</span><small>{{ $file->getSizeName() }}</small></span>{!! Icons::svg('download') !!}</a></li>
                @endforeach
            </ul>
        @endif
    </details>
@endforeach
@if ($older)
    <button type="button" class="btn btn-default btn-sm mi-older" data-mi-older="{{ route('master_inbox.preview', ['id' => $ticket->id, 'before' => $older, 'view_as' => $context['view_as_id']]) }}">{{ __('Older messages') }}</button>
@endif
