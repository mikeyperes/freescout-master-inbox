{{-- The folder and its size, for screen readers. On the screen the search box and the foot of the list say the same. --}}
<h1 class="sr-only mi-title">{{ $folder }} <small>{{ __($conversations->total() === 1 ? ':count conversation' : ':count conversations', ['count' => number_format($conversations->total())]) }}</small></h1>
