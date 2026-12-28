{{-- The module's one style sheet, on its own pages only. The file's date in the address makes browsers fetch a new release. --}}
<link rel="stylesheet" href="{{ asset('modules/masterinbox/css/inbox.css') }}?v={{ @filemtime(public_path('modules/masterinbox/css/inbox.css')) }}">
