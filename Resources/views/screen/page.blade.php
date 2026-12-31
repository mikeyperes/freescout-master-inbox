{{-- The inbox: folders, the list of tickets, and the ticket being read, in the order of the mail portal. --}}
@extends('layouts.app')
@section('title', __('Inbox'))
@section('body_class', 'mi-screen')
@section('no_footer', 'none')

@php
    use Modules\MasterInbox\Screen\Icons;
    use Modules\MasterInbox\Screen\Places;
    use Modules\MasterInbox\Services\Features;
    $reads = Features::enabled('preview');
    // What other modules show beside the list. It stands in the reading pane while no ticket is open.
    ob_start();
    \Eventy::action('masterinbox.panel', $conversations, $context, $params);
    $panel = trim(ob_get_clean());
@endphp

@section('stylesheets')
@include('masterinbox::screen.styles')
@endsection

@section('sidebar')
@include('masterinbox::screen.side')
@endsection

@section('content')
<div id="master-inbox" class="mi-density-{{ $density }} {{ $reads || $panel !== '' ? 'mi-has-pane' : '' }}" data-readonly="{{ (int)$readonly }}"
    @if ($reads) data-ticket-url="{{ \Modules\MasterInbox\Preview\Address::of(\Modules\MasterInbox\Screen\Actions::ID, null, $status, $context) }}" data-notices="{{ route('master_inbox.notices') }}" data-active="{{ \App\Conversation::STATUS_ACTIVE }}" @endif
    data-actions="{{ json_encode((object)$actions) }}" data-words="{{ json_encode([
        'failed' => __('Could not confirm the action. Check the ticket before trying again.'),
        'date' => __('Choose a future time and check access.'),
        'hidden' => __('The flag stays hidden for 5 days'),
        'hide' => __('Unable to hide the flag. Reload the inbox and check your access.'),
        'density' => __('Could not save the density.'),
        'unsaved' => __('The draft on this ticket could not be saved. It is still open, so go back to it:'),
        'done' => __('Done'), 'refused' => __('Refused'), 'undone' => __('Failed'),
    ]) }}"
    @if (isset($snapshot))
        data-refresh="{{ route('master_inbox.refresh', $params + ['page' => $conversations->currentPage(), 'view_as' => $context['view_as_id'], 'release' => \Modules\MasterInbox\Screen\Assets::version()]) }}"
        data-interval="{{ Features::interval() }}" data-since="{{ json_encode($snapshot['versions']) }}"
    @endif>
    {!! Icons::sheet() !!}
    {!! Places::show('page_command', $context) !!}
    <section class="mi-column" aria-label="{{ __('Tickets') }}">
        <div data-mi-part="title">
            @if (isset($snapshot)){!! $snapshot['parts']['title'] !!}@else @include('masterinbox::screen.title')@endif
        </div>
        @include('masterinbox::screen.search')
        <div data-mi-part="bulk">
            @if (isset($snapshot)){!! $snapshot['parts']['bulk'] !!}@else @include('masterinbox::screen.bulk')@endif
        </div>
        @include('masterinbox::screen.notices')
        {!! Places::show('list_top', $context) !!}
        <div class="mi-list" data-mi-part="frame">
            @if (isset($snapshot)){!! \Modules\MasterInbox\Refresh\Snapshot::html($snapshot) !!}@else @include('masterinbox::screen.frame')@endif
        </div>
    </section>
    @if ($reads || $panel !== '')
        @include('masterinbox::screen.pane')
    @endif
    @if (!$readonly && Features::enabled('snooze'))
        @include('masterinbox::screen.snooze')
    @endif
    @includeWhen(!$readonly, 'masterinbox::screen.compose')
</div>
@endsection

{{--
    Summary: puts the page's two dialogs at the end of the page.
    Issue: Save view and Shortcuts opened under their own dimming layer, so nothing in them could be clicked. The page's
    content is a layer of its own, below the dimming that Bootstrap adds at the end of the page.
    Solution: the place FreeScout keeps for dialogs, outside that layer. Raising the content's layer would lift the whole
    list over the dimming with them.
    Test: Views/CatalogTest and Shortcuts/KeysTest, "dialog outside the list".
--}}
@section('body_bottom')
{!! Places::show('page_notice', $context) !!}
@if (Features::enabled('shortcuts'))
    @include('masterinbox::screen.keys')
@endif
@if ($manageViews)
    @include('masterinbox::screen.view')
@endif
@endsection

@section('javascripts')
@include('masterinbox::screen.scripts')
@endsection
