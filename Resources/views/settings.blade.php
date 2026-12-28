{{-- Master Inbox settings, in the help desk's own form, followed by the sections other modules add. --}}
@extends('layouts.app')
@section('title', 'Master Inbox settings')

@section('stylesheets')
@include('masterinbox::partials.styles')
@endsection

@section('content')
@php
    ob_start();
    \Eventy::action('masterinbox.settings', auth()->user());
    $more = trim(ob_get_clean());
@endphp
<div class="section-heading">{{ __('Master Inbox settings') }}</div>
@include('partials/flash_messages')
<div id="mi-settings">
    <form class="form-horizontal margin-top" method="post" action="{{ route('master_inbox.settings') }}">
        {{ csrf_field() }}
        <input type="hidden" name="landing" value="0">
        <div class="form-group">
            <label for="mi-landing" class="col-sm-3 control-label">{{ __('Open All Mail after sign-in') }}</label>
            <div class="col-sm-7">
                <div class="controls"><div class="onoffswitch-wrap"><div class="onoffswitch">
                    <input type="checkbox" name="landing" value="1" id="mi-landing" class="onoffswitch-checkbox" {{ $landing ? 'checked' : '' }}>
                    <label class="onoffswitch-label" for="mi-landing"></label>
                </div></div></div>
                <p class="form-help">{{ __('Turn this off to restore the dashboard. Direct ticket links always open the ticket.') }}</p>
            </div>
        </div>
        @foreach ($parts as $key => $title)
            <input type="hidden" name="{{ $key }}" value="0">
            <div class="form-group">
                <label for="mi-{{ $key }}" class="col-sm-3 control-label">{{ __($title) }}</label>
                <div class="col-sm-7">
                    <div class="controls"><div class="onoffswitch-wrap"><div class="onoffswitch">
                        <input type="checkbox" name="{{ $key }}" value="1" id="mi-{{ $key }}" class="onoffswitch-checkbox" {{ \Modules\MasterInbox\Services\Features::enabled($key) ? 'checked' : '' }}>
                        <label class="onoffswitch-label" for="mi-{{ $key }}"></label>
                    </div></div></div>
                </div>
            </div>
        @endforeach
        <div class="form-group">
            <label class="col-sm-3 control-label" for="mi-interval">{{ __('Refresh interval (seconds)') }}</label>
            <div class="col-sm-7"><input class="form-control" id="mi-interval" type="number" name="interval" min="15" max="3600" value="{{ \Modules\MasterInbox\Services\Features::interval() }}" required></div>
        </div>
        <div class="form-group">
            <div class="col-sm-7 col-sm-offset-3">
                <button class="btn btn-primary">{{ __('Save') }}</button>
                <a class="btn btn-link" href="{{ route('master_inbox.index') }}">{{ __('Go to the Master Inbox') }}</a>
            </div>
        </div>
    </form>
    @if ($more !== '')
        <div class="mi-more">{!! $more !!}</div>
    @endif
</div>
@endsection
