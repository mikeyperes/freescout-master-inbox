{{-- Badge markup belongs to the inbox. Blade escapes every label. --}}
@foreach ($badges as $badge)
    <span class="mi-pill {{ $badge['class'] }}" title="{{ $badge['label'] }}"><span class="mi-clip">{{ $badge['label'] }}</span></span>
@endforeach
