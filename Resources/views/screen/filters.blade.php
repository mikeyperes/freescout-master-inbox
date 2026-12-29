{{-- Every filter field, the inbox's own and those of other modules, each under its label. --}}
@foreach ($extensions['filters'] as $key => $filter)
    <div class="mi-field">
        <label for="mi-filter-{{ $key }}">{{ $filter['label'] }}</label>
        @if (isset($filter['options']))
            <select class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]">
                <option value="">{{ __('Any') }}</option>
                @foreach ($filter['options'] as $value => $label)
                    <option value="{{ $value }}" {{ ($params['filters'][$key] ?? '') === (string)$value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        @else
            <input type="{{ in_array($filter['type'] ?? '', ['number', 'date'], true) ? $filter['type'] : 'text' }}" @if (($filter['type'] ?? '') === 'number') min="1" max="99999" step="1" @endif class="form-control" id="mi-filter-{{ $key }}" name="filters[{{ $key }}]" maxlength="200" value="{{ $params['filters'][$key] ?? '' }}">
        @endif
    </div>
@endforeach
