{{-- The mailboxes a new ticket can be written from. "New ticket" in the main menu opens this list. --}}
<div class="mi-menu mi-menu-scroll" id="mi-new" popover aria-label="{{ __('New ticket') }}">
    <p class="mi-menu-title">{{ __('New ticket in') }}</p>
    @foreach ($context['mailboxes'] as $mailbox)
        <a href="{{ url('/mailbox/'.$mailbox->id.'/new-ticket') }}"><span class="mi-dot {{ $tone($mailbox->id) }}"></span>{{ $mailbox->name }}</a>
    @endforeach
</div>
