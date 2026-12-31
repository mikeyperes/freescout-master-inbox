{{-- The inbox's own actions, between FreeScout's in the bar of a ticket. The style sheet puts them in order. --}}
@php
    use Modules\MasterInbox\Refresh\Presenter;
    use Modules\MasterInbox\Screen\Icons;
    use Modules\MasterInbox\Screen\Places;
    use Modules\MasterInbox\Services\Features;
    $state = Presenter::state($conversation);
@endphp
<button type="button" class="mi-ib mi-back" data-mi-leave title="{{ __('Back to the list') }}" aria-label="{{ __('Back to the list') }}">{!! Icons::svg('arrow-left') !!}<span>{{ __('Back') }}</span></button>
<strong class="mi-bar-subject">{{ $conversation->getSubject() }}</strong>
@if ($ticket && !$readonly)
    @if (in_array($state, ['active', 'pending'], true))
        <button type="button" class="mi-ib mi-bar-close" data-mi-do="close" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">{!! Icons::svg('circle-check') !!}<span>{{ __('Close') }}</span></button>
    @else
        <button type="button" class="mi-ib mi-bar-close" data-mi-do="reopen" title="{{ __('Reopen') }}" aria-label="{{ __('Reopen') }}">{!! Icons::svg('rotate-ccw') !!}<span>{{ __('Reopen') }}</span></button>
    @endif
    @if (Features::enabled('snooze') && $asleep)
        <button type="button" class="mi-ib mi-bar-snooze" data-mi-do="snooze" value="wake" title="{{ __('Unsnooze') }}" aria-label="{{ __('Unsnooze') }}">{!! Icons::svg('bell-off') !!}<span>{{ __('Unsnooze') }}</span></button>
    @elseif (Features::enabled('snooze'))
        <button type="button" class="mi-ib mi-bar-snooze" data-mi-pick="snooze" title="{{ __('Snooze') }}" aria-label="{{ __('Snooze') }}">{!! Icons::svg('clock') !!}<span>{{ __('Snooze') }}</span></button>
    @endif
    @if ($state !== 'spam')
        <button type="button" class="mi-ib mi-ib-spam mi-bar-spam" data-mi-do="spam" title="{{ __('Mark as spam') }}" aria-label="{{ __('Mark as spam') }}">{!! Icons::svg('shield-alert') !!}<span>{{ __('Spam') }}</span></button>
    @endif
    <a class="mi-ib mi-bar-full" href="{{ url('/conversation/'.$conversation->id) }}" target="_top" data-mi-whole title="{{ __('Open the full ticket') }}" aria-label="{{ __('Open the full ticket') }}">{!! Icons::svg('external-link') !!}</a>
    {!! Places::show('pane_actions', $context, $ticket) !!}
@endif
