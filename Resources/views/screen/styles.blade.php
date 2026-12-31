{{-- The module's style sheets, on its own pages only. The version and the file's date in the address make browsers fetch a new release. --}}
@foreach (['parts', 'screen'] as $sheet)
<link rel="stylesheet" href="{{ \Modules\MasterInbox\Screen\Assets::url('css/'.$sheet.'.css') }}">
@endforeach
