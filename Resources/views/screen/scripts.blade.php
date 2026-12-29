{{-- One small file for each job, after FreeScout's own scripts. screen.js comes first: the others share what it holds. --}}
@php
    $jobs = array_keys(array_filter([
        'screen' => true, 'list' => true, 'actions' => !$readonly, 'select' => !$readonly && $bulk,
        'pane' => \Modules\MasterInbox\Services\Features::enabled('preview'), 'refresh' => isset($snapshot),
        'views' => $manageViews, 'keys' => $keys,
    ]));
@endphp
@foreach ($jobs as $job)
<script src="{{ \Modules\MasterInbox\Screen\Assets::url('js/'.$job.'.js') }}"></script>
@endforeach
