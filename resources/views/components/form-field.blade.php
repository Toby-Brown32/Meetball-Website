<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-white/70">{{ $label }}</label>
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $name }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @if($required) required @endif
        @if($min !== null) min="{{ $min }}" @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-xl border-white/25 bg-white/5 px-4 py-2.5 text-white placeholder-white/40 focus:border-brand focus:ring-brand']) }}
    >
    @error($name)
        <p class="mt-2 text-sm text-team-salmons">{{ $message }}</p>
    @enderror
</div>
