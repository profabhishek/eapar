{{--
    Renders admin-built fields.
    $fields   field definitions (from the APAR's frozen form)
    $values   stored answers keyed by field key
    $editable true to show inputs
    $prefix   unique id prefix
--}}
@php($values = $values ?? [])
@foreach($fields as $field)
    @php($type = \App\Enums\FieldType::from($field['type']))
    @php($id = $prefix.'_'.$field['key'])
    @php($name = 'answers['.$field['key'].']')
    @php($err = 'answers.'.$field['key'])
    @php($value = $editable ? old('answers.'.$field['key'], $values[$field['key']] ?? null) : ($values[$field['key']] ?? null))

    @if($type === \App\Enums\FieldType::Heading)
        <h3 class="h6 mt-4 mb-2 border-bottom pb-1 text-uppercase small-muted">{{ $field['label'] }}</h3>
        @if($field['help_text'])<p class="small-muted">{{ $field['help_text'] }}</p>@endif
        @continue
    @endif

    <div class="mb-3">
        @if(! $editable)
            <div class="fw-semibold">{{ $field['label'] }}</div>
            <div class="pre-wrap">@if(is_array($value)){{ implode(', ', $value) }}@elseif($value === null || $value === '')<span class="text-muted">—</span>@elseif($type === \App\Enums\FieldType::Date){{ \Carbon\Carbon::parse($value)->format('d M Y') }}@else{{ $value }}@endif</div>
        @else
            @if(in_array($type, [\App\Enums\FieldType::Radio, \App\Enums\FieldType::Checkboxes, \App\Enums\FieldType::YesNo], true))
                <fieldset>
                <legend class="form-label fs-6 fw-semibold mb-1">{{ $field['label'] }} @if($field['required'])<span class="text-danger" aria-hidden="true">*</span>@endif</legend>
            @else
                <label class="form-label fw-semibold" for="{{ $id }}">{{ $field['label'] }} @if($field['required'])<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            @endif

            @switch($type)
                @case(\App\Enums\FieldType::Text)
                    <input class="form-control @error($err) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" maxlength="{{ (int) ($field['max'] ?? 255) }}" @if($field['required']) aria-required="true" @endif>
                    @break
                @case(\App\Enums\FieldType::Textarea)
                    <textarea class="form-control @error($err) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" rows="4" maxlength="{{ (int) ($field['max'] ?? 5000) }}" @if($field['required']) aria-required="true" @endif>{{ $value }}</textarea>
                    @break
                @case(\App\Enums\FieldType::Number)
                    <input class="form-control @error($err) is-invalid @enderror" type="number" step="0.01" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if($field['min'] !== null) min="{{ $field['min'] }}" @endif @if($field['max'] !== null) max="{{ $field['max'] }}" @endif>
                    @break
                @case(\App\Enums\FieldType::Date)
                    <input class="form-control @error($err) is-invalid @enderror" type="date" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" min="1950-01-01" max="2100-12-31">
                    @break
                @case(\App\Enums\FieldType::Email)
                    <input class="form-control @error($err) is-invalid @enderror" type="email" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" maxlength="191">
                    @break
                @case(\App\Enums\FieldType::Select)
                    <select class="form-select @error($err) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}">
                        <option value="">— Select —</option>
                        @foreach($field['options'] as $opt)
                            <option value="{{ $opt }}" @selected($value === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                    @break
                @case(\App\Enums\FieldType::Radio)
                @case(\App\Enums\FieldType::YesNo)
                    @php($opts = $type === \App\Enums\FieldType::YesNo ? ['Yes', 'No'] : $field['options'])
                    @foreach($opts as $i => $opt)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" id="{{ $id }}_{{ $i }}" name="{{ $name }}" value="{{ $opt }}" @checked($value === $opt)>
                            <label class="form-check-label" for="{{ $id }}_{{ $i }}">{{ $opt }}</label>
                        </div>
                    @endforeach
                    @break
                @case(\App\Enums\FieldType::Checkboxes)
                    @php($chosen = is_array($value) ? $value : [])
                    @foreach($field['options'] as $i => $opt)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="{{ $id }}_{{ $i }}" name="{{ $name }}[]" value="{{ $opt }}" @checked(in_array($opt, $chosen, true))>
                            <label class="form-check-label" for="{{ $id }}_{{ $i }}">{{ $opt }}</label>
                        </div>
                    @endforeach
                    @break
            @endswitch

            @if(in_array($type, [\App\Enums\FieldType::Radio, \App\Enums\FieldType::Checkboxes, \App\Enums\FieldType::YesNo], true))
                </fieldset>
            @endif
            @if($field['help_text'])<div class="form-text">{{ $field['help_text'] }}</div>@endif
            @if($type->limitMeaning() === 'length' && ($field['min'] || $field['max']))
                <div class="form-text">{{ $field['min'] ? 'At least '.(int) $field['min'].' characters. ' : '' }}{{ $field['max'] ? 'At most '.(int) $field['max'].' characters.' : '' }}</div>
            @endif
            @error($err)<div class="text-danger small">{{ $message }}</div>@enderror
            @error($err.'.*')<div class="text-danger small">{{ $message }}</div>@enderror
        @endif
    </div>
@endforeach
