@extends('layouts.app')

@section('title', $run->displayKey().' report | '.$project->name)

@section('content')
    @php
        $statusStyles = [
            'open' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'aborted' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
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
        $kpiCounts = collect($summary['results'])->pluck('count', 'key');
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 space-y-2">
                <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500 print:hidden dark:text-slate-400">
                    <ol class="flex items-center gap-1.5">
                        <li>
                            <a
                                href="{{ route('projects.test-runs.show', [$project, $run]) }}"
                                class="-ml-2.5 inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                </svg>
                                Back to the run
                            </a>
                        </li>
                    </ol>
                </nav>

                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $run->displayKey() }} &middot; Run report</p>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $run->name }}</h1>
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $statusStyles[$run->status] ?? $statusStyles['open'] }}">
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

            <a
                href="{{ route('projects.test-runs.report.export', [$project, $run]) }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 print:hidden dark:focus-visible:ring-offset-slate-950"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Download CSV
            </a>
        </header>

        {{-- KPI summary row --}}
        <dl class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total</dt>
                <dd class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-white">{{ $summary['total'] }}</dd>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ Str::plural('case', $summary['total']) }} in run</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Passed</dt>
                <dd class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-emerald-600 dark:text-emerald-400">{{ $kpiCounts['passed'] ?? 0 }}<span class="text-base font-medium text-slate-400 dark:text-slate-500"> passed</span></dd>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">of {{ $summary['total'] }} cases in the run</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Failed</dt>
                <dd class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-rose-600 dark:text-rose-400">{{ $kpiCounts['failed'] ?? 0 }}<span class="text-base font-medium text-slate-400 dark:text-slate-500"> failed</span></dd>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">needs triage</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Blocked</dt>
                <dd class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-amber-600 dark:text-amber-400">{{ $kpiCounts['blocked'] ?? 0 }}<span class="text-base font-medium text-slate-400 dark:text-slate-500"> blocked</span></dd>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">waiting on environment or data</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Not run</dt>
                <dd class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-white">{{ $kpiCounts['not_run'] ?? 0 }}<span class="text-base font-medium text-slate-400 dark:text-slate-500"> not run</span></dd>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $kpiCounts['skipped'] ?? 0 }} skipped · otherwise still open</p>
            </div>
        </dl>

        @if ($run->cases->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <x-empty-state heading="No cases in this run" description="This run was started without any frozen cases." />
            </div>
        @else
            <section aria-labelledby="run-report-cases-heading" class="space-y-4">
                <h2 id="run-report-cases-heading" class="text-base font-semibold text-slate-900 dark:text-white">Frozen cases</h2>

                @foreach ($rows as $row)
                    <article class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-start gap-x-3 gap-y-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                                {{ $row['position'] }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $row['title'] }}</h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $severityStyles[$row['severity']] ?? $severityStyles['major'] }}">
                                        {{ ucfirst($row['severity']) }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $resultStyles[$row['status']] ?? $resultStyles['not_run'] }}">
                                        {{ $row['status_label'] }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if (empty($row['steps']))
                            <p class="px-5 py-4 text-sm text-slate-500 dark:text-slate-400">No steps were recorded for this case.</p>
                        @else
                            <ol class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($row['steps'] as $step)
                                    <li class="flex gap-3 px-5 py-3 text-sm">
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

                        <div class="space-y-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                            @if ($row['recorded_at'])
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Recorded by {{ $row['recorder'] ?? 'a deleted account' }}
                                    <x-local-time :at="$row['recorded_at']" />
                                </p>
                            @endif

                            @if ($row['notes'])
                                <p class="text-sm text-slate-600 dark:text-slate-300">{{ $row['notes'] }}</p>
                            @endif

                            @if ($row['defects']->isNotEmpty())
                                <ul class="space-y-1 border-t border-slate-200 pt-2 dark:border-slate-800">
                                    @foreach ($row['defects'] as $defect)
                                        <li class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $defect->displayKey() }}</span>
                                            <span>{{ $defect->title }}</span>
                                            <span class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ ucfirst(str_replace('_', ' ', $defect->status)) }}</span>
                                            <span class="rounded-md border px-1.5 py-0.5 {{ $severityStyles[$defect->severity] ?? $severityStyles['major'] }}">{{ ucfirst($defect->severity) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
