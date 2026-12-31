{{-- The look of a ticket in the pane: what it shares with the list, then its own sheet. --}}
@foreach (['parts', 'pane'] as $sheet)
<link rel="stylesheet" href="{{ \Modules\MasterInbox\Screen\Assets::url('css/'.$sheet.'.css') }}">
@endforeach
