{{-- Fixed ordered step rows: blank rows are ignored on submit. --}}
@php
    $existing = collect($steps)->values();
@endphp

<fieldset>
    <legend class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Steps</legend>
    <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">Numbered in order. Leave a row blank to skip it.</p>

    <div class="space-y-2.5">
        @for ($i = 0; $i < $rows; $i++)
            @php($step = $existing->get($i))
            <div class="flex items-start gap-3">
                <span class="mt-2 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                    {{ $i + 1 }}
                </span>
                <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2">
                    <div>
                        <label for="{{ $prefix }}-step-{{ $i }}-action" class="sr-only">Step {{ $i + 1 }} action</label>
                        <input
                            id="{{ $prefix }}-step-{{ $i }}-action"
                            type="text"
                            name="steps[{{ $i }}][action]"
                            value="{{ $step->action ?? '' }}"
                            maxlength="1000"
                            placeholder="Action {{ $i + 1 }}"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-600"
                        >
                    </div>
                    <div>
                        <label for="{{ $prefix }}-step-{{ $i }}-expected" class="sr-only">Step {{ $i + 1 }} expected result</label>
                        <input
                            id="{{ $prefix }}-step-{{ $i }}-expected"
                            type="text"
                            name="steps[{{ $i }}][expected_result]"
                            value="{{ $step->expected_result ?? '' }}"
                            maxlength="1000"
                            placeholder="Expected result {{ $i + 1 }}"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-600"
                        >
                    </div>
                </div>
            </div>
        @endfor
    </div>
</fieldset>
