@props([
    'model',
    'submit' => null,
    'error' => null,
])

{{--
    A segmented six-digit code input. Auto-advances, supports pasting a full
    code, syncs to the given wire:model, and (optionally) calls the given
    wire method automatically when all six digits are filled.
--}}
<div
    x-data="{
        digits: ['', '', '', '', '', ''],
        sync() {
            $wire.set('{{ $model }}', this.digits.join(''), false);
        },
        handleInput(index, event) {
            let value = event.target.value.replace(/\D/g, '');
            this.digits[index] = value.slice(-1);
            this.sync();
            if (value && index < 5) {
                this.$refs['digit' + (index + 1)].focus();
            }
            this.maybeSubmit();
        },
        handleKeydown(index, event) {
            if (event.key === 'Backspace' && ! this.digits[index] && index > 0) {
                this.$refs['digit' + (index - 1)].focus();
            }
        },
        handlePaste(event) {
            const pasted = (event.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
            if (! pasted) return;
            event.preventDefault();
            pasted.split('').forEach((char, i) => this.digits[i] = char);
            this.sync();
            this.$refs['digit' + Math.min(pasted.length, 5)].focus();
            this.maybeSubmit();
        },
        maybeSubmit() {
            @if ($submit)
                if (this.digits.join('').length === 6) { $wire.{{ $submit }}(); }
            @endif
        },
        clear() {
            this.digits = ['', '', '', '', '', ''];
            this.sync();
            this.$refs.digit0.focus();
        },
    }"
    x-on:accounts-otp-clear.window="clear()"
    {{ $attributes->class(['pf-otp']) }}
>
    <div class="flex items-center gap-1.5" @paste="handlePaste($event)">
        @foreach (range(0, 5) as $i)
            <input
                x-ref="digit{{ $i }}"
                x-model="digits[{{ $i }}]"
                @input="handleInput({{ $i }}, $event)"
                @keydown="handleKeydown({{ $i }}, $event)"
                type="text"
                inputmode="numeric"
                autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                maxlength="1"
                aria-label="{{ __('Digit :number', ['number' => $i + 1]) }}"
                @class([
                    'pf-otp-digit size-9 rounded-md border bg-white text-center text-sm font-semibold text-zinc-950 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-zinc-900 dark:text-white',
                    'border-zinc-950/10 focus:border-zinc-950/30 focus:ring-zinc-950/10 dark:border-white/10 dark:focus:ring-white/20' => ! $error,
                    'border-red-500 focus:border-red-500 focus:ring-red-500/20' => $error,
                ])
            />
        @endforeach
    </div>

    @if ($error)
        <p class="pf-error mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
