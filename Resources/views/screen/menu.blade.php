{{-- The groups of the folder column with their counts. A group folds away, and the browser remembers which. --}}
@php use Modules\MasterInbox\Screen\Icons; @endphp
@foreach ($groups as $name => $group)
    <details class="mi-group" data-mi-group="{{ $name }}" open>
        <summary>{!! Icons::svg('chevron-down', 'mi-i-s') !!}{{ $group['title'] }}</summary>
        <ul>
            @foreach ($group['entries'] as $entry)
                <li><a class="mi-folder mi-folder-{{ $entry['key'] }} {{ $entry['open'] ? 'mi-on' : '' }}" href="{{ $entry['url'] }}" title="{{ $entry['label'] }}" {!! $entry['open'] ? 'aria-current="page"' : '' !!}>{!! Icons::svg($entry['icon']) !!}<span class="mi-folder-name">{{ $entry['label'] }}</span> <span class="mi-folder-count">{{ $entry['count'] ? number_format($entry['count']) : '' }}</span></a></li>
            @endforeach
            @if ($name === 'views' && !isset($extensions['folders'][$status]))
                <li><button type="button" class="mi-folder" data-toggle="modal" data-target="#mi-view-dialog">{!! Icons::svg('plus') !!}<span class="mi-folder-name">{{ __('Save this list as a view') }}</span></button></li>
            @elseif ($name === 'views' && isset($extensions['folders'][$status]['personal_id']))
                <li><button type="button" class="mi-folder" data-toggle="modal" data-target="#mi-view-dialog">{!! Icons::svg('x') !!}<span class="mi-folder-name">{{ __('Remove this view') }}</span></button></li>
            @endif
        </ul>
    </details>
@endforeach
@if ($mailboxes)
    <details class="mi-group" data-mi-group="mailboxes" open>
        <summary>{!! Icons::svg('chevron-down', 'mi-i-s') !!}{{ __('Mailboxes') }}</summary>
        <ul>
            @foreach ($mailboxes as $mailbox)
                <li><a class="mi-folder {{ $mailbox['open'] ? 'mi-on' : '' }}" href="{{ $mailbox['url'] }}" title="{{ $mailbox['open'] ? __('Show all mailboxes again') : $mailbox['label'] }}" {!! $mailbox['open'] ? 'aria-current="true"' : '' !!}><span class="mi-dot {{ $mailbox['tone'] }}"></span><span class="mi-folder-name">{{ $mailbox['label'] }}</span> <span class="mi-box-count">{{ $mailbox['count'] ? number_format($mailbox['count']) : '' }}</span></a></li>
            @endforeach
        </ul>
    </details>
@endif
