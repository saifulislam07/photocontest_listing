@props(['name', 'label', 'checked' => false, 'id' => null])

{{--
    On/off switch using Bootstrap 4's CSS-only custom-switch.

    Replaces <x-adminlte-input-switch>, which needs the bootstrap-switch jQuery
    plugin — never installed here, so every form with a switch threw a
    JavaScript error. Submits 1 when on and nothing when off, which is what
    the boolean rule and $request->boolean() expect.
--}}
@php($id = $id ?? str_replace(['[', ']'], ['-', ''], $name))

<div {{ $attributes->merge(['class' => 'form-group']) }}>
    <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="1" @checked($checked)>
        <label class="custom-control-label" for="{{ $id }}">{{ $label }}</label>
        @error($name)
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>
