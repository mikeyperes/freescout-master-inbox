{{-- The cards and the foot of the list. The cards are inserted separately, so a refresh sends only the changed ones. --}}
@php use Modules\MasterInbox\Screen\Icons; @endphp
@if ($conversations->count())
    <ol class="mi-cards" aria-label="{{ $folder }}">
        @if (!empty($fragment))
            <!--mi-rows-->
        @else
            @foreach ($conversations as $ticket)
                @include('masterinbox::screen.card')
            @endforeach
        @endif
    </ol>
    <div class="mi-foot">
        <span>{{ $folder }}, {{ __(':from–:to of :total', ['from' => number_format($conversations->firstItem()), 'to' => number_format($conversations->lastItem()), 'total' => number_format($conversations->total())]) }}</span>
        @if ($conversations->hasPages())
            <nav class="mi-pages" aria-label="{{ __('Inbox pages') }}">
                @if (!$conversations->onFirstPage())
                    <a class="mi-ib" rel="prev" href="{{ $conversations->previousPageUrl() }}" title="{{ __('Previous page') }}" aria-label="{{ __('Previous page') }}">{!! Icons::svg('chevron-left') !!}</a>
                @endif
                <span>{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
                @if ($conversations->hasMorePages())
                    <a class="mi-ib" rel="next" href="{{ $conversations->nextPageUrl() }}" title="{{ __('Next page') }}" aria-label="{{ __('Next page') }}">{!! Icons::svg('chevron-right') !!}</a>
                @endif
            </nav>
        @endif
    </div>
@else
    <div class="mi-empty">
        {!! Icons::svg('inbox') !!}
        @if ($conversations->total())
            <p>{{ __('There are no tickets on this page.') }}</p>
            <a class="btn btn-default" href="{{ $link([]) }}">{{ __('Go to the first page') }}</a>
        @elseif ($narrowed)
            <p>{{ __('No tickets in :folder match your search.', ['folder' => $folder]) }}</p>
            <a class="btn btn-default" href="{{ $clear }}">{{ __('Clear filters') }}</a>
        @else
            <p>{{ __('There are no tickets in :folder.', ['folder' => $folder]) }}</p>
        @endif
    </div>
@endif
