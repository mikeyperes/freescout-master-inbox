{{-- Every key and the personal opt-out, in the help desk's own dialog at the end of the page. A key is listed only when its action is there. --}}
@php
    $lists = [__('Move around') => [
        'J' => __('Next ticket'), 'K' => __('Previous ticket'), 'Enter' => __('Read the ticket here'), 'U' => __('Back to the list'),
        '/' => __('Search'), '?' => __('Show shortcuts'),
    ]];
    if (!$readonly) {
        $lists[__('On the selected ticket')] = array_filter([
            'O' => __('Open the full ticket'), 'R' => __('Reply'), 'N' => __('Write a note'), 'F' => __('Forward'),
            'M' => isset($actions['mine']) ? __('Assign to me') : '', 'A' => isset($actions['assign']) ? __('Assign to someone') : '',
            'E' => isset($actions['close']) ? __('Close ticket') : '', 'B' => isset($actions['snooze']) ? __('Snooze') : '',
            'V' => isset($actions['move']) ? __('Move to a mailbox') : '', '!' => isset($actions['spam']) ? __('Mark as spam') : '',
        ]);
        if ($bulk) {
            $lists[__('Select several')] = ['X' => __('Select the ticket'), 'Shift J' => __('Select down'), 'Shift K' => __('Select up'), 'Esc' => __('Clear the selection')];
        }
    }
@endphp
<div class="modal fade mi-dialog" id="mi-keys" role="dialog" tabindex="-1" aria-labelledby="mi-keys-title" data-enabled="{{ (int)$keys }}">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" title="{{ __('Dismiss') }}" aria-label="{{ __('Dismiss') }}">&times;</button>
            <h4 class="modal-title" id="mi-keys-title">{{ __('Keyboard shortcuts') }}</h4>
        </div>
        <div class="modal-body">
            @unless ($keys)
                <p class="mi-off">{{ __('Shortcuts are turned off for you.') }}</p>
            @endunless
            <div class="mi-keys">
                @foreach ($lists as $title => $list)
                    <div>
                        <h5>{{ $title }}</h5>
                        @foreach ($list as $key => $does)
                            <p><kbd>{{ $key }}</kbd> {{ $does }}</p>
                        @endforeach
                    </div>
                @endforeach
            </div>
            @unless ($readonly)
                <p class="mi-soft">{{ __('C closes a ticket too. Typing in a field pauses the keys, and no key ever sends a message.') }}</p>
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
