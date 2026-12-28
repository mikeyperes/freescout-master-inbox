{{-- Key help and the personal opt-out, in the help desk's own dialog at the end of the page. --}}
<div class="modal fade mi-dialog" id="mi-keys" role="dialog" tabindex="-1" aria-labelledby="mi-keys-title" data-enabled="{{ (int)$keys }}" data-error="{{ __('Action failed. Reload and check your access.') }}">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Dismiss') }}">&times;</button>
            <h4 class="modal-title" id="mi-keys-title">{{ __('Keyboard shortcuts') }}</h4>
        </div>
        <div class="modal-body">
            @unless ($keys)
                <p class="mi-off">{{ __('Shortcuts are turned off for you.') }}</p>
            @endunless
            <div class="mi-keys">
                <div>
                    <h5>{{ __('Move around') }}</h5>
                    <p><kbd>J</kbd> {{ __('Next ticket') }}</p>
                    <p><kbd>K</kbd> {{ __('Previous ticket') }}</p>
                    <p><kbd>/</kbd> {{ __('Search') }}</p>
                    <p><kbd>?</kbd> {{ __('Show shortcuts') }}</p>
                </div>
                @unless ($readonly)
                    <div>
                        <h5>{{ __('On the selected ticket') }}</h5>
                        <p><kbd>O</kbd> {{ __('Open') }}</p>
                        <p><kbd>R</kbd> {{ __('Reply') }}</p>
                        <p><kbd>M</kbd> {{ __('Assign to me') }}</p>
                        <p><kbd>C</kbd> {{ __('Close ticket') }}</p>
                    </div>
                @endunless
            </div>
            @unless ($readonly)
                <p class="mi-soft">{{ __('Use J or K to select a ticket first. Typing in a field pauses shortcuts.') }}</p>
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
