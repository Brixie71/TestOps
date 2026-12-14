@extends('layouts.app')

@section('title', $run->displayKey().' | '.$project->name)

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
        $severityStyles = [
            'blocker' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-900/70 dark:bg-red-500/15 dark:text-red-300',
            'critical' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400',
            'major' => 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900/70 dark:bg-orange-500/10 dark:text-orange-400',
            'minor' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'trivial' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
        ];
        $resultStyles = [
            'passed' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'failed' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400',
            'blocked' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
            'skipped' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
            'not_run' => 'border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400',
        ];
        $resultDots = [
            'passed' => 'bg-emerald-500',
            'failed' => 'bg-red-500',
            'blocked' => 'bg-amber-500',
            'skipped' => 'bg-slate-400',
        ];
        $resultLabels = [
            'passed' => 'Passed',
            'failed' => 'Failed',
            'blocked' => 'Blocked',
            'skipped' => 'Skipped',
            'not_run' => 'Not run',
        ];

        $totalCases = $run->cases->count();
        $recorded = $run->cases->filter(fn ($runCase) => $runCase->result !== null)->count();
        $statusCounts = $run->cases
            ->filter(fn ($runCase) => $runCase->result !== null)
            ->countBy(fn ($runCase) => $runCase->result->status);
        $percent = $totalCases > 0 ? (int) round(($recorded / $totalCases) * 100) : 0;
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 space-y-2">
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
                                href="{{ route('projects.test-runs.index', $project) }}"
                                class="inline-flex min-h-11 items-center rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                            >
                                Test runs
                            </a>
                        </li>
                        <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                        <li aria-current="page" class="text-slate-700 dark:text-slate-300">{{ $run->displayKey() }}</li>
                    </ol>
                </nav>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $run->name }}</h1>
                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        {{ $run->displayKey() }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $statusStyles[$run->status] ?? $statusStyles['open'] }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDots[$run->status] ?? $statusDots['open'] }}" aria-hidden="true"></span>
                        {{ ucfirst($run->status) }}
                    </span>
                </div>

                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Started <x-local-time :at="$run->started_at" fallback="—" />
                    by {{ $run->author?->name ?? 'a deleted account' }}
                    @if ($run->completed_at)
                        &middot; Finished <x-local-time :at="$run->completed_at" fallback="—" />
                    @endif
                </p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center lg:shrink-0 lg:pt-12">
                <a
                    href="{{ route('projects.test-runs.report', [$project, $run]) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Run report
                </a>

                @if ($run->isOpen() && $canManage)
                    <form method="POST" action="{{ route('projects.test-runs.complete', [$project, $run]) }}" class="contents sm:flex">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 sm:w-auto"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            Complete run
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('projects.test-runs.abort', [$project, $run]) }}"
                        class="contents sm:flex"
                        data-confirm-delete
                        data-confirm-title="Abort this run?"
                        data-confirm-text="The run is stopped and marked as aborted. Results already recorded are kept."
                        data-confirm-button="Abort run"
                    >
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-600 shadow-sm transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10 sm:w-auto"
                        >
                            Abort run
                        </button>
                    </form>
                @endif
            </div>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                {{ $errors->first() }}
            </div>
        @endif

        <section aria-labelledby="run-progress-heading" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            <h2 id="run-progress-heading" class="sr-only">Run progress</h2>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Recorded results</p>
                    <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">
                        {{ $recorded }}<span class="text-base font-medium text-slate-400 dark:text-slate-500"> / {{ $totalCases }} {{ Str::plural('case', $totalCases) }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($statusCounts as $status => $count)
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $resultStyles[$status] ?? $resultStyles['not_run'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $resultDots[$status] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                            {{ $resultLabels[$status] ?? ucfirst($status) }}
                            <span class="font-semibold tabular-nums">{{ $count }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800" role="presentation">
                <div class="h-full rounded-full bg-indigo-500 transition-colors" style="width: {{ $percent }}%;"></div>
            </div>
        </section>

        <section aria-labelledby="run-cases-heading" class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 id="run-cases-heading" class="text-base font-semibold text-slate-900 dark:text-white">Frozen cases</h2>
                <span class="text-xs font-medium text-slate-400 tabular-nums dark:text-slate-500">{{ $totalCases }}</span>
            </div>

            @foreach ($run->cases as $runCase)
                <article class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start gap-x-4 gap-y-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                            {{ $runCase->position }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $runCase->title }}</h3>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $severityStyles[$runCase->severity] ?? $severityStyles['major'] }}">
                                    {{ ucfirst($runCase->severity) }}
                                </span>
                                @if ($runCase->result)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $resultStyles[$runCase->result->status] ?? $resultStyles['not_run'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $resultDots[$runCase->result->status] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                                        {{ $resultLabels[$runCase->result->status] ?? ucfirst($runCase->result->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if (empty($runCase->steps))
                        <p class="px-5 py-4 text-sm text-slate-500 dark:text-slate-400 sm:px-6">No steps were recorded for this case.</p>
                    @else
                        <ol class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($runCase->steps as $step)
                                <li class="flex gap-3 px-5 py-3 text-sm sm:px-6">
                                    <span class="shrink-0 font-medium text-slate-400 tabular-nums dark:text-slate-500">{{ $loop->iteration }}.</span>
                                    <div class="min-w-0 space-y-1">
                                        <p class="text-slate-800 dark:text-slate-200">{{ $step['action'] }}</p>
                                        @if (! empty($step['expected_result']))
                                            <p class="text-xs text-slate-500 dark:text-slate-400">Expected: {{ $step['expected_result'] }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                        @if ($runCase->result)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $resultStyles[$runCase->result->status] ?? $resultStyles['not_run'] }}">
                                    {{ $resultLabels[$runCase->result->status] ?? ucfirst($runCase->result->status) }}
                                </span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                    Recorded by {{ $runCase->result->recorder?->name ?? 'a deleted account' }}
                                    <x-local-time :at="$runCase->result->recorded_at" />
                                </span>
                            </div>

                            @if ($runCase->result->notes)
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $runCase->result->notes }}</p>
                            @endif
                        @else
                            <p class="text-xs text-slate-500 dark:text-slate-400">No result recorded.</p>
                        @endif

                        @if ($run->isOpen() && $canManage)
                            <form method="POST" action="{{ route('projects.test-runs.results.store', [$project, $run]) }}" class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,11rem)_minmax(0,1fr)_auto] sm:items-end">
                                @csrf
                                <input type="hidden" name="test_run_case_id" value="{{ $runCase->id }}">

                                <div>
                                    <label for="result-status-{{ $runCase->id }}" class="block text-xs font-medium text-slate-600 dark:text-slate-400">Result</label>
                                    <select
                                        id="result-status-{{ $runCase->id }}"
                                        name="status"
                                        required
                                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                                    >
                                        @foreach (\App\Models\TestResult::STATUSES as $status)
                                            <option value="{{ $status }}" @selected(($runCase->result->status ?? null) === $status)>{{ $resultLabels[$status] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="result-notes-{{ $runCase->id }}" class="block text-xs font-medium text-slate-600 dark:text-slate-400">Notes</label>
                                    <input
                                        id="result-notes-{{ $runCase->id }}"
                                        name="notes"
                                        type="text"
                                        maxlength="2000"
                                        value="{{ $runCase->result->notes ?? '' }}"
                                        placeholder="Observations, failures, links to defects..."
                                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-500"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                                >
                                    Save result
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    </div>
@endsection
