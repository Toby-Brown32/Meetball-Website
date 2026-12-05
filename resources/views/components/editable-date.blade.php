<span x-data="{ editing: @js($startsOpen) }" class="inline-flex items-center gap-2">
    <button type="button" x-show="! editing" x-on:click="editing = true; $nextTick(() => $refs.input.focus())" class="group inline-flex items-center gap-2 text-left underline decoration-white/30 decoration-dashed underline-offset-4 hover:decoration-white" title="Change the date">
        <x-date-value :date="$date" :style="$style" />
        <span class="text-xs font-semibold uppercase tracking-wide text-white/50 group-hover:text-white/80">Change</span>
    </button>
    <input x-ref="input" x-show="editing" style="display: none" type="date" name="{{ $name }}" value="{{ $value }}"@if($form) form="{{ $form }}"@endif required aria-label="Date" class="rounded-md border-0 bg-white/10 px-2 py-1 text-sm text-white [color-scheme:dark] focus:ring-2 focus:ring-yellow-300/60">
    @if($slot->isNotEmpty())
        <span x-show="editing" style="display: none" class="inline-flex items-center gap-2">{{ $slot }}</span>
    @endif
</span>
