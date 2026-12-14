{{--
    Shared project form card used by create and edit.
    Expects: $action, $project (nullable), $submitLabel, $cancelUrl, $heading, $description.
    The controller is the validation boundary.
--}}
@php
    $project = $project ?? null;
@endphp

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
        <h1 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ $heading }}</h1>
        <p class="mt-1 text-sm leading-relaxed text-slate-500 dark:text-slate-400">{{ $description }}</p>
    </div>

    <form action="{{ $action }}" method="POST" class="px-5 py-5 sm:px-6 sm:py-6">
        @csrf
        @if ($project)
            @method('PATCH')
        @endif

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="project-name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Name</label>
                <input
                    id="project-name"
                    type="text"
                    name="name"
                    maxlength="255"
                    required
                    autocomplete="off"
                    placeholder="e.g. Payments platform"
                    value="{{ old('name', $project?->name) }}"
                    @error('name') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:ring-2 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 @error('name') border-rose-300 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500/60 @else border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-slate-700 @enderror"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="project-code" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Code</label>
                <input
                    id="project-code"
                    type="text"
                    name="code"
                    maxlength="50"
                    required
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="e.g. PAY"
                    value="{{ old('code', $project?->code) }}"
                    @error('code') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border bg-white px-3 py-2.5 font-mono text-sm uppercase text-slate-900 placeholder:text-slate-400 outline-none transition focus:ring-2 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 @error('code') border-rose-300 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500/60 @else border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-slate-700 @enderror"
                >
                @error('code')
                    <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Short unique identifier: letters, numbers, dashes, and underscores. Stored in uppercase.</p>
            </div>

            <div class="md:col-span-2">
                <label for="project-description" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Description</label>
                <textarea
                    id="project-description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    placeholder="What is this project testing, and who is it for?"
                    @error('description') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:ring-2 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 @error('description') border-rose-300 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500/60 @else border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-slate-700 @enderror"
                >{{ old('description', $project?->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-end">
            <a
                href="{{ $cancelUrl }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
            >
                Cancel
            </a>
            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
            >
                {{ $submitLabel }}
            </button>
        </div>
    </form>
</div>
