{{-- What other modules say about a ticket, as chips. Every chip has its own class by the name of its column. Blade escapes each label. --}}
@foreach ($details as $detail)
    @foreach ($detail['badges'] as $badge)
        <span class="mi-cell-{{ $detail['key'] }} mi-chip mi-pill {{ $badge['class'] }}" title="{{ $badge['label'] }}"><span class="mi-clip">{{ $badge['label'] }}</span></span>
    @endforeach
    @if ($detail['text'] !== '' && (!$detail['long'] || !empty($whole)))
        <span class="mi-cell-{{ $detail['key'] }} mi-chip" title="{{ $detail['label'] }}: {{ $detail['text'] }}"><span class="mi-soft">{{ $detail['label'] }}</span> <span class="mi-clip">{{ $detail['text'] }}</span></span>
    @endif
@endforeach
