{{-- Shared folder sidebar. --}}
@include('partials/sidebar_menu_toggle')
<div class="sidebar-title">{{ __('Master Inbox') }}</div>
@if (isset($snapshot))
    {!! $snapshot['parts']['menu'] !!}
@else
    @include('masterinbox::refresh.menu')
@endif
