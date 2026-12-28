{{-- Refresh the picker only when its available actions change. --}}
    @if ($bulk)
        <form id="mi-bulk" class="mi-bulk" method="post" aria-label="{{ __('Actions for the ticked tickets') }}">
            {{ csrf_field() }}
            <div class="mi-bulk-head">
                <strong aria-live="polite"><span class="mi-number" data-mi-ticked>0</span> {{ __('selected') }}</strong>
                <button type="button" class="btn btn-link btn-sm" data-mi-clear>{{ __('Clear') }}</button>
            </div>
            @foreach ($bulk as $action)
                @if (!empty($action['picker']))
                    <div class="mi-bulk-set">
                        @include('masterinbox::bulk.controls')
                    </div>
                @else
                    <button class="btn btn-default btn-sm" formaction="{{ $action['url'] }}">{{ $action['label'] }}</button>
                @endif
            @endforeach
        </form>
    @endif
