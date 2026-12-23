@props([
    'name' => '',
    'id' => '',
    'label' => '',
    'placeholder' => 'กรุณาเลือก',
    'options' => [],
    'selected' => null,
    'required' => false,
    'disabled' => false,
    'multiple' => false,
    'help' => null,
    'error' => null,
    'searchable' => true,
])

<div class="form-group @if($error) has-error @endif">
    @if($label)
        <label for="{{ $id ?: $name }}" class="form-label @if($required) required @endif">
            {{ $label }}
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <select 
        name="{{ $name }}" 
        id="{{ $id ?: $name }}"
        class="form-select select2-init @if($error) is-invalid @endif"
        @if($required) required @endif
        @if($disabled) disabled @endif
        @if($multiple) multiple @endif
        {!! $attributes->merge(['data-allow-clear' => $searchable ? 'true' : 'false']) !!}
    >
        @if(!$multiple && !$required)
            <option value="">{{ $placeholder }}</option>
        @endif

        @forelse($options as $value => $label)
            <option value="{{ $value }}" @selected($value == $selected || (is_array($selected) && in_array($value, $selected)))>
                {{ $label }}
            </option>
        @empty
        @endforelse
    </select>

    @if($error)
        <div class="invalid-feedback d-block">
            {{ $error }}
        </div>
    @endif

    @if($help)
        <small class="form-text text-muted d-block mt-1">
            {{ $help }}
        </small>
    @endif
</div>

<style>
    .required::after {
        content: ' ';
    }
    
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        min-height: 38px;
    }
    
    .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    .select2-container--bootstrap-5 .select2-selection.select2-selection--multiple .select2-selection__choice {
        background-color: #007bff;
        border-color: #0056b3;
    }
    
    .select2-results__option--highlighted {
        background-color: #007bff !important;
        color: white !important;
    }
</style>
