{{-- Use the stock Bootstrap dialog for key help and personal opt-out. --}}
<div class="modal fade" id="mi-keys" role="dialog" tabindex="-1" aria-labelledby="mi-keys-title" data-enabled="{{ (int)$keys }}" data-error="{{ __('Action failed. Reload and check your access.') }}">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Dismiss') }}">&times;</button>
            <h4 class="modal-title" id="mi-keys-title">{{ __('Keyboard shortcuts') }}</h4>
        </div>
        <div class="modal-body">
            <p><kbd>J</kbd> {{ __('Next ticket') }} · <kbd>K</kbd> {{ __('Previous ticket') }}</p>
            <p><kbd>/</kbd> {{ __('Search') }} · <kbd>?</kbd> {{ __('Show shortcuts') }}</p>
            @unless ($readonly)
                <p><kbd>O</kbd> {{ __('Open') }} · <kbd>R</kbd> {{ __('Reply') }}</p>
                <p><kbd>M</kbd> {{ __('Assign to me') }} · <kbd>C</kbd> {{ __('Close ticket') }}</p>
                <p>{{ __('Use J or K to select a ticket first. Typing in a field pauses shortcuts.') }}</p>
            @endunless
        </div>
        @unless ($readonly)
            <form class="modal-footer" method="post" action="{{ route('master_inbox.keys') }}">
                {{ csrf_field() }}
                <button class="btn btn-default" name="enabled" value="{{ $keys ? '0' : '1' }}">{{ $keys ? __('Turn off for me') : __('Turn on for me') }}</button>
            </form>
        @endunless
    </div></div>
</div>
