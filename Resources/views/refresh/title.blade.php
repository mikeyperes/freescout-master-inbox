{{-- Current folder and result count. --}}
        <h2 class="mi-title">{{ $folder }} <small>{{ __($conversations->total() === 1 ? ':count conversation' : ':count conversations', ['count' => number_format($conversations->total())]) }}</small></h2>
