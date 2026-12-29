{{-- The bar for ticked tickets, in the place of the search bar, and the lists a person or mailbox is chosen from. Redrawn when the choices change. --}}
@php
    use Modules\MasterInbox\Screen\Icons;
    // The inbox's own actions are icons. What other modules added stands behind the last one.
    $native = collect($bulk)->first(function ($item) { return !empty($item['picker']); });
    $more = array_filter($bulk, function ($item) { return empty($item['picker']); });
@endphp
@unless ($readonly)
    @if ($bulk)
        <form id="mi-bulk" class="mi-bar mi-bulk" method="post" aria-label="{{ __('Actions for the ticked tickets') }}">
            {{ csrf_field() }}
            <input type="checkbox" data-mi-all title="{{ __('Select every ticket on this page') }}" aria-label="{{ __('Select every ticket on this page') }}">
            <button type="button" class="mi-ib" data-mi-clear title="{{ __('Clear the selection') }}" aria-label="{{ __('Clear the selection') }}">{!! Icons::svg('x') !!}</button>
            <strong aria-live="polite"><span data-mi-ticked>0</span> {{ __('selected') }}</strong>
            <span class="mi-gap"></span>
            @if ($native)
                <button type="button" class="mi-ib" data-mi-pick="assign" title="{{ __('Assign to…') }}" aria-label="{{ __('Assign to…') }}">{!! Icons::svg('user-round-check') !!}</button>
                <button type="button" class="mi-ib" data-mi-do="close" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">{!! Icons::svg('circle-check') !!}</button>
                <button type="button" class="mi-ib" data-mi-do="reopen" title="{{ __('Reopen') }}" aria-label="{{ __('Reopen') }}">{!! Icons::svg('rotate-ccw') !!}</button>
                <button type="button" class="mi-ib" data-mi-pick="move" title="{{ __('Move to mailbox…') }}" aria-label="{{ __('Move to mailbox…') }}">{!! Icons::svg('folder-input') !!}</button>
                <button type="button" class="mi-ib mi-ib-spam" data-mi-do="spam" title="{{ __('Mark as spam') }}" aria-label="{{ __('Mark as spam') }}">{!! Icons::svg('shield-alert') !!}</button>
            @endif
            @if ($more)
                <button type="button" class="mi-ib" popovertarget="mi-bulk-more" title="{{ __('More actions') }}" aria-label="{{ __('More actions') }}">{!! Icons::svg('ellipsis-vertical') !!}</button>
                <div class="mi-menu" id="mi-bulk-more" popover aria-label="{{ __('More actions') }}">
                    @foreach ($more as $action)
                        <button formaction="{{ $action['url'] }}">{!! Icons::svg('check') !!}{{ $action['label'] }}</button>
                    @endforeach
                </div>
            @endif
        </form>
        <div class="mi-answer hidden" role="status" data-mi-answer data-url="{{ $native ? route('master_inbox.bulk', $params) : '' }}">
            <ul></ul>
            <button type="button" class="btn btn-default btn-sm" data-mi-answered>{{ __('Back to the list') }}</button>
        </div>
    @endif
    @if ($people)
        <div class="mi-menu mi-menu-scroll" id="mi-pick-assign" popover aria-label="{{ __('Assign to') }}">
            <p class="mi-menu-title">{{ __('Assign to') }}</p>
            @foreach ($people as $person)
                <button type="button" data-mi-give="assign" value="{{ $person->id }}"><span class="mi-owner" aria-hidden="true">{{ \Modules\MasterInbox\Screen\Card::initials($person->getFullName()) }}</span>{{ $person->getFullName() }}</button>
            @endforeach
        </div>
    @endif
    @if ($native)
        <div class="mi-menu mi-menu-scroll" id="mi-pick-move" popover aria-label="{{ __('Move to mailbox') }}">
            <p class="mi-menu-title">{{ __('Move to mailbox') }}</p>
            @foreach ($native['destinations'] as $target)
                <button type="button" data-mi-give="move" value="{{ $target->id }}"><span class="mi-dot {{ $tone($target->id) }}"></span>{{ $target->name }}</button>
            @endforeach
        </div>
    @endif
@endunless
