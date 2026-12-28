{{-- Shared list shell, with rows inserted separately. --}}
        <div class="mi-list">
            @if ($conversations->count())
                <div class="dropdown mi-sort">
                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">{{ __('Sort') }}: {{ $columns[$params['sort']] }} {{ $arrow }} <span class="caret"></span></button>
                    <ul class="dropdown-menu">
                        @foreach ($sortable as $key => $label)
                            <li class="{{ $params['sort'] === $key ? 'active' : '' }}"><a href="{{ $link(['sort' => $key, 'direction' => $turn($key)]) }}">{{ $label }} {{ $params['sort'] === $key ? $arrow : '' }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="mi-scroll">
                    <table class="table mi-table">
                        <thead><tr>
                            @if ($bulk)
                                <th scope="col" class="mi-cell-select"><input type="checkbox" data-mi-all aria-label="{{ __('Select every ticket on this page') }}"></th>
                            @endif
                            @foreach ($columns as $key => $label)
                                <th scope="col" class="mi-cell-{{ $key }}" aria-sort="{{ $params['sort'] === $key ? ($params['direction'] === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                    @if (isset($sortable[$key]))
                                        <a href="{{ $link(['sort' => $key, 'direction' => $turn($key)]) }}">{{ $label }} {{ $params['sort'] === $key ? $arrow : '' }}</a>
                                    @else
                                        {{ $label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                        @if (!empty($fragment))
                            <!--mi-rows-->
                        @else
                            @foreach ($conversations as $ticket)
                                @include('masterinbox::partials.row')
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
                <div class="mi-foot">
                    <span>{{ __(':from–:to of :total', ['from' => number_format($conversations->firstItem()), 'to' => number_format($conversations->lastItem()), 'total' => number_format($conversations->total())]) }}</span>
                    @if ($conversations->hasPages())
                        <nav class="mi-pages" aria-label="{{ __('Inbox pages') }}">
                            @if (!$conversations->onFirstPage())
                                <a class="btn btn-default btn-sm" rel="prev" href="{{ $conversations->previousPageUrl() }}">{{ __('Previous') }}</a>
                            @endif
                            <span>{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
                            @if ($conversations->hasMorePages())
                                <a class="btn btn-default btn-sm" rel="next" href="{{ $conversations->nextPageUrl() }}">{{ __('Next') }}</a>
                            @endif
                        </nav>
                    @endif
                </div>
            @else
                <div class="mi-empty">
                    <i class="glyphicon glyphicon-inbox" aria-hidden="true"></i>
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
        </div>
