@extends('layouts.app')

@section('title', 'Test report | '.$project->name)

@section('content')
    @php
        $runStatusStyles = [
            'open' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'aborted' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
        ];
        $showDefectColumn = $rows->isNotEmpty() && $rows->first()['open_defects'] !== null;
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-6">
        <a
            href="{{ route('projects.show', $project) }}"
            class="inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-slate-500 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 print:hidden dark:text-slate-400 dark:hover:text-slate-200"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
            Back to the project
        </a>

        <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $project->code }} &middot; Test report</p>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $project->name }}</h1>
            </div>

            <x-status-badge :status="$project->status" />
        </header>

        <a
            href="{{ route('projects.report.export', $project) }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 print:hidden"
        >
            Download CSV
        </a>

        <section aria-label="Summary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Runs</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $summary['runs'] }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Pass rate</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $summary['pass_rate'] ?? '—' }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Latest run</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $summary['latest_run']?->displayKey() ?? '—' }}</p>
                @if ($summary['latest_run'])
                    <p class="mt-1 truncate text-sm text-slate-500 dark:text-slate-400">{{ $summary['latest_run']->name }}</p>
                @endif
            </div>

            @if ($summary['open_defects'] !== null)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Open defects</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $summary['open_defects'] }}</p>
                </div>
            @endif
        </section>

        @if ($summary['runs'] === 0)
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <x-empty-state heading="No test runs yet" description="Start a run from the testing workspace to build a report." />
            </div>
        @else
            <section aria-labelledby="project-report-runs-heading" class="space-y-4">
                <h2 id="project-report-runs-heading" class="text-base font-semibold text-slate-900 dark:text-white">Runs</h2>

                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <th scope="col" class="px-4 py-3">TR-#</th>
                                <th scope="col" class="px-4 py-3">Name</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Started</th>
                                <th scope="col" class="px-4 py-3">Completed</th>
                                <th scope="col" class="px-4 py-3 text-right">Cases</th>
                                <th scope="col" class="px-4 py-3 text-right">Passed</th>
                                <th scope="col" class="px-4 py-3 text-right">Failed</th>
                                <th scope="col" class="px-4 py-3 text-right">Blocked</th>
                                <th scope="col" class="px-4 py-3 text-right">Skipped</th>
                                <th scope="col" class="px-4 py-3 text-right">Not run</th>
                                <th scope="col" class="px-4 py-3 text-right">Pass rate</th>
                                @if ($showDefectColumn)
                                    <th scope="col" class="px-4 py-3 text-right">Open defects</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($rows as $row)
                                <tr class="text-slate-700 dark:text-slate-300">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">
                                        <a
                                            href="{{ route('projects.test-runs.show', [$project, $row['run']]) }}"
                                            class="rounded text-indigo-600 transition-colors hover:text-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400"
                                        >
                                            {{ $row['run']->displayKey() }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3">{{ $row['run']->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $runStatusStyles[$row['run']->status] ?? $runStatusStyles['open'] }}">
                                            {{ ucfirst($row['run']->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-local-time :at="$row['run']->started_at" fallback="—" />
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-local-time :at="$row['run']->completed_at" fallback="—" />
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ $row['cases'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['passed'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['failed'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['blocked'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['skipped'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['not_run'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium">{{ $row['pass_rate'] ?? '—' }}</td>
                                    @if ($showDefectColumn)
                                        <td class="px-4 py-3 text-right">{{ $row['open_defects'] }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-pagination :paginator="$runs" label="runs" />
            </section>
        @endif
    </div>
@endsection
