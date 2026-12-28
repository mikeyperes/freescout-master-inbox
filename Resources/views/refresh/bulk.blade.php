{{-- Refresh the picker only when its available actions change. --}}
    @if ($bulk)
        <form id="mi-bulk" class="mi-bulk" method="post" aria-label="{{ __('Actions for the ticked tickets') }}">
            {{ csrf_field() }}
            <strong aria-live="polite"><span data-mi-ticked>0</span> {{ __('selected') }}</strong>
            @foreach ($bulk as $action)
                @if (!empty($action['picker']))
                    @include('masterinbox::bulk.controls')
                @else
                    <button class="btn btn-default btn-sm" formaction="{{ $action['url'] }}">{{ $action['label'] }}</button>
                @endif
            @endforeach
            <button type="button" class="btn btn-link btn-sm" data-mi-clear>{{ __('Clear') }}</button>
        </form>
    @endif
