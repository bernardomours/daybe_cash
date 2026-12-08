@props(['label', 'name', 'for' => null])

<div {{ $attributes }}>
    <label class="label" for="{{ $for ?? $name }}">{{ $label }}</label>
    {{ $slot }}
    @error($name)
        <p class="mt-1.5 text-sm font-medium text-expense" role="alert">{{ $message }}</p>
    @enderror
</div>
