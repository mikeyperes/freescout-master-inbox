{{-- The folder menu with its counts, in the help desk's own side menu. Folders from other modules follow as their own group. --}}
@php
    $icons = [
        'inbox' => 'inbox', 'responded' => 'send', 'closed' => 'ok-circle',
        'drafts' => 'edit', 'spam' => 'ban-circle', 'all' => 'th-list',
        'waiting_us' => 'hourglass', 'waiting_customer' => 'comment', 'snoozed' => 'time',
    ];
    // A thin line goes above All Mail, above the added folders, and around the person's own saved views.
    $breaks = ['all'];
    $before = null;
    foreach ($extensions['folders'] as $key => $added) {
        $own = isset($added['personal_id']);
        if ($own) {
            $icons[$key] = 'bookmark';
        }
        if ($own !== $before) {
            $breaks[] = $key;
        }
        $before = $own;
    }
@endphp
<ul class="sidebar-menu mi-folders" aria-label="{{ __('Folders') }}">
    @foreach ($folders as $key => $label)
        <li class="{{ $params['status'] === $key ? 'active' : '' }} {{ in_array($key, $breaks, true) ? 'mi-folder-group' : '' }}">
            <a href="{{ $link(['status' => $key]) }}" title="{{ $label }}" {!! $params['status'] === $key ? 'aria-current="page"' : '' !!}><i class="glyphicon glyphicon-{{ $icons[$key] ?? 'folder-open' }}"></i> <span class="mi-folder-name">{{ $label }}</span> <span class="mi-folder-count">{{ number_format($counts[$key]) }}</span></a>
        </li>
    @endforeach
</ul>
