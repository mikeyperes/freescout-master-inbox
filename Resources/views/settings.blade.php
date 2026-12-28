@extends('layouts.app')
@section('title', 'Master Inbox settings')
@section('content')
@include('partials/flash_messages')
<div class="container-fluid">
<h2>Master Inbox settings</h2>
<form method="post" action="{{ route('master_inbox.settings') }}">
    {{ csrf_field() }}
    <input type="hidden" name="landing" value="0">
    <div class="checkbox"><label><input type="checkbox" name="landing" value="1" {{ $landing ? 'checked' : '' }}> Open All Mail after sign-in</label></div>
    <p class="help-block">Turn this off to restore the dashboard. Direct ticket links always open the ticket.</p>
    <button class="btn btn-primary">Save</button>
    <a class="btn btn-default" href="{{ route('master_inbox.index') }}">Master Inbox</a>
</form>
@php
    \Eventy::action('masterinbox.settings', auth()->user());
@endphp
</div>
@endsection
