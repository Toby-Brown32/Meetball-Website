<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-white/70">{{ $label }}</label>
    <select
        name="{{ $name }}"
        id="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-xl border-white/25 bg-white/5 px-4 py-2.5 text-white focus:border-brand focus:ring-brand']) }}
    >
        {{ $slot }}
    </select>
    @error($name)
        <p class="mt-2 text-sm text-team-salmons">{{ $message }}</p>
    @enderror
</div>
