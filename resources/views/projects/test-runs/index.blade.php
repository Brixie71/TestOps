@extends('layouts.app')

@section('title', 'Test runs | '.$project->name)

@section('content')
    @php
        $statusStyles = [
            'open' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'aborted' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
        ];
        $statusDots = [
            'open' => 'bg-sky-500',
            'completed' => 'bg-emerald-500',
            'aborted' => 'bg-amber-500',
        ];
        $totalCases = $suites->sum(fn ($suite) => $suite->testCases->count());
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        <header>
            <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500 dark:text-slate-400">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li>
                        <a
                            href="{{ route('projects.index') }}"
                            class="-ml-2.5 inline-flex min-h-11 items-center rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                        >
                            Projects
                        </a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                    <li>
                        <a
                            href="{{ route('projects.show', $project) }}"
                            class="inline-flex min-h-11 items-center rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                        >
                            {{ $project->name }}
                        </a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                    <li>
                        <a
                            href="{{ route('projects.testing.index', $project) }}"
                            class="inline-flex min-h-11 items-center rounded-lg px-1 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                        >
                            Testing
                        </a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                    <li aria-current="page" class="text-slate-700 dark:text-slate-300">Test runs</li>
                </ol>
            </nav>

            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Test runs</h1>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Replay a suite as a run and record the outcome of every case. Each run keeps a frozen copy of its cases.
            </p>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid items-start gap-4 sm:gap-6 lg:grid-cols-5">
            @if ($canManage)
                <section
                    aria-labelledby="start-run-heading"
                    class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:sticky lg:top-6 lg:col-span-2"
                >
                    <h2 id="start-run-heading" class="border-b border-slate-200 px-5 py-4 text-sm font-semibold text-slate-900 dark:border-slate-800 dark:text-white">
                        Start a run
                    </h2>

                    <form method="POST" action="{{ route('projects.test-runs.store', $project) }}" class="px-5 py-5 sm:px-6">
                        @csrf

                        <div>
                            <label for="run-name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Run name</label>
                            <input
                                id="run-name"
                                name="name"
                                type="text"
                                required
                                maxlength="255"
                                value="{{ old('name') }}"
                                placeholder="e.g. Release 2.4 regression"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-500"
                            >
                        </div>

                        @if ($suites->isEmpty())
                            <p class="mt-5 rounded-lg border border-dashed border-slate-300 px-3.5 py-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                Create a suite and at least one case before starting a run.
                            </p>
                        @else
                            <fieldset class="mt-5">
                                <legend class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-300">Cases</legend>
                                <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="font-semibold tabular-nums">{{ $totalCases }}</span>
                                    {{ Str::plural('case', $totalCases) }} available. Leave every box unchecked to include all of them.
                                </p>

                                <div class="space-y-3">
                                    @foreach ($suites as $suite)
                                        <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-slate-800">
                                            <p class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/75 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-300">
                                                <span class="truncate">{{ $suite->name }}</span>
                                                <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-500 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-700">
                                                    {{ $suite->testCases->count() }}
                                                </span>
                                            </p>

                                            @forelse ($suite->testCases as $case)
                                                <label class="flex cursor-pointer items-start gap-3 border-b border-slate-100 px-3.5 py-2.5 text-sm text-slate-700 transition-colors last:border-b-0 hover:bg-slate-50 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800/60">
                                                    <input
                                                        type="checkbox"
                                                        name="case_ids[]"
                                                        value="{{ $case->id }}"
                                                        @checked(in_array($case->id, (array) old('case_ids', []), true))
                                                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-600 dark:bg-slate-950"
                                                    >
                                                    <span class="min-w-0">
                                                        <span class="font-medium text-slate-900 dark:text-white">{{ $case->displayKey() }}</span>
                                                        {{ $case->title }}
                                                    </span>
                                                </label>
                                            @empty
                                                <p class="px-3.5 py-3 text-xs text-slate-400 dark:text-slate-500">No cases in this suite.</p>
                                            @endforelse
                                        </div>
                                    @endforeach
                                </div>

                                <button
                                    type="submit"
                                    class="mt-5 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.617-1.608 1.467-1.773a41.527 41.527 0 0110.566 0c.85.165 1.467.917 1.467 1.773V18.75c0 .856-.617 1.608-1.467 1.773a41.527 41.527 0 01-10.566 0c-.85-.165-1.467-.917-1.467-1.773V5.653z" />
                                    </svg>
                                    Start run
                                </button>
                            </fieldset>
                        @endif
                    </form>
                </section>
            @endif

            <section
                aria-labelledby="runs-heading"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 {{ $canManage ? 'lg:col-span-3' : 'lg:col-span-5' }}"
            >
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <div class="flex items-center gap-2.5">
                        <h2 id="runs-heading" class="text-sm font-semibold text-slate-900 dark:text-white">Runs</h2>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            {{ $runs->count() }}
                        </span>
                    </div>
                </div>

                @if ($runs->isEmpty())
                    <x-empty-state heading="No runs yet" description="Start a run to snapshot the selected cases." />
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($runs as $run)
                            <li>
                                <a
                                    href="{{ route('projects.test-runs.show', [$project, $run]) }}"
                                    class="group flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800/50 sm:px-6"
                                >
                                    <span class="inline-flex shrink-0 items-center rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                        {{ $run->displayKey() }}
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-slate-900 transition-colors group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400">
                                            {{ $run->name }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                            <span class="tabular-nums">{{ $run->cases_count }}</span> {{ Str::plural('case', $run->cases_count) }}
                                            &middot;
                                            Started <x-local-time :at="$run->started_at" fallback="—" />
                                        </span>
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $statusStyles[$run->status] ?? $statusStyles['open'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDots[$run->status] ?? $statusDots['open'] }}" aria-hidden="true"></span>
                                        {{ ucfirst($run->status) }}
                                    </span>
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition-colors group-hover:text-slate-600 dark:text-slate-500 dark:group-hover:text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
