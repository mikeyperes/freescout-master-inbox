{{-- The reading pane. Until a ticket is chosen it says how to choose one and holds what other modules show beside the list. --}}
@php use Modules\MasterInbox\Screen\Icons; @endphp
<section class="mi-pane" id="mi-preview" aria-label="{{ __('Ticket') }}" data-error="{{ __('Unable to load this ticket.') }}" data-name="{{ __('Ticket') }}" data-loading="{{ __('Loading the ticket…') }}" data-back="{{ __('Back to the list') }}">
    <div class="mi-idle">
        @if ($reads)
            {!! Icons::svg('mails') !!}
            <p>{{ __('Choose a ticket to read it here.') }}</p>
            @if ($keys)
                <p class="mi-soft"><kbd>J</kbd> <kbd>K</kbd> {{ __('move through the list') }}, <kbd>Enter</kbd> {{ __('opens a ticket') }}, <kbd>?</kbd> {{ __('shows every key') }}</p>
            @endif
        @endif
        @if ($panel !== '')
            <aside class="mi-panel" id="mi-panel">{!! $panel !!}</aside>
        @endif
    </div>
    {{-- The open ticket: FreeScout's own page, in a frame of its own so that its scripts and those of other modules start fresh for each ticket. --}}
    <div class="mi-peek" data-mi-peek hidden></div>
</section>
