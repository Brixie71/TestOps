@extends('layouts.app')

@section('title', $project->name.' | TestOps')

@section('content')
    @php
        $owner = $project->owner;
        $ownerDeactivated = $owner && method_exists($owner, 'trashed') && $owner->trashed();
        $can = $can ?? [];
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-8">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 space-y-2">
                <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    <ol class="flex flex-wrap items-center gap-1.5">
                        <li>
                            <a
                                href="{{ route('projects.index') }}"
                                class="-ml-2.5 inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                </svg>
                                Projects
                            </a>
                        </li>
                        <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                        <li aria-current="page" class="truncate text-slate-700 dark:text-slate-300">{{ $project->name }}</li>
                    </ol>
                </nav>

                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $project->name }}</h1>
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $project->code }}</span>
                    <x-status-badge :status="$project->status" />
                </div>

                @if ($project->description)
                    <p class="max-w-2xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">{{ $project->description }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:shrink-0 lg:pt-8">
                @if ($can['view_testing'] ?? false)
                    <a
                        href="{{ route('projects.testing.index', $project) }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        Testing
                    </a>
                @endif

                @can('update', $project)
                    <a
                        href="{{ route('projects.edit', $project) }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                        Edit
                    </a>
                @endcan

                @can('delete', $project)
                    <form
                        method="POST"
                        action="{{ route('projects.destroy', $project) }}"
                        data-confirm-delete
                        data-confirm-title="Delete {{ $project->name }}?"
                        data-confirm-text="This permanently removes the project. Deletion is blocked while it holds suites, cases, runs, or defects."
                        class="lg:ml-2 lg:border-l lg:border-slate-200 lg:pl-3 dark:lg:border-slate-800"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            Delete
                        </button>
                    </form>
                @endcan
            </div>
        </header>

        @if ($errors->any() && ! old('dialog'))
            <div role="alert" class="rounded-lg border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($report)
            @php
                $summary = $report['summary'];
                $resultSlices = array_values(array_filter(
                    $summary['results'],
                    fn (array $slice): bool => $slice['count'] > 0,
                ));
                $resultTotal = array_sum(array_column($resultSlices, 'count'));
                $resultDotStyles = [
                    'passed' => 'bg-emerald-500',
                    'failed' => 'bg-rose-500',
                    'blocked' => 'bg-amber-500',
                    'skipped' => 'bg-slate-400',
                    'not_run' => 'bg-slate-300 dark:bg-slate-600',
                ];
            @endphp

            {{-- KPI cards plus the project-wide result breakdown. --}}
            <section aria-labelledby="project-stats-heading" class="grid gap-4 lg:grid-cols-3">
                <h2 id="project-stats-heading" class="sr-only">Project statistics</h2>

                <dl class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <dt class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            <span class="h-1.5 w-1.5 rounded-full bg-indigo-500" aria-hidden="true"></span>
                            Runs
                        </dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">{{ $summary['runs'] }}</dd>
                        <dd class="mt-1 text-xs text-slate-500 dark:text-slate-400">Across this project</dd>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <dt class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            Pass rate
                        </dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">{{ $summary['pass_rate'] ?? '—' }}</dd>
                        <dd class="mt-1 text-xs text-slate-500 dark:text-slate-400">Passed of recorded results</dd>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <dt class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            <span class="h-1.5 w-1.5 rounded-full bg-sky-500" aria-hidden="true"></span>
                            Latest run
                        </dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">{{ $summary['latest_run']?->displayKey() ?? '—' }}</dd>
                        <dd class="mt-1 truncate text-xs text-slate-500 dark:text-slate-400">{{ $summary['latest_run']?->name ?? 'No runs yet' }}</dd>
                    </div>

                    @if ($summary['open_defects'] !== null)
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <dt class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                Open defects
                            </dt>
                            <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">{{ $summary['open_defects'] }}</dd>
                            <dd class="mt-1 text-xs text-slate-500 dark:text-slate-400">Still awaiting a fix</dd>
                        </div>
                    @endif
                </dl>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-baseline justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Results by outcome</h3>
                        <p class="text-xs text-slate-500 tabular-nums dark:text-slate-400">{{ $resultTotal }} {{ Str::plural('result', $resultTotal) }}</p>
                    </div>

                    @if ($resultTotal === 0)
                        <p class="mt-6 text-sm text-slate-500 dark:text-slate-400">No results recorded yet.</p>
                    @else
                        <div class="mt-4 flex flex-col items-center gap-4 sm:flex-row sm:gap-5">
                            <div data-chart="project-results" class="h-32 w-32 shrink-0"></div>

                            <ul class="w-full min-w-0 flex-1 space-y-2 text-xs">
                                @foreach ($resultSlices as $slice)
                                    <li class="flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 items-center gap-2 text-slate-600 dark:text-slate-300">
                                            <span class="h-2 w-2 shrink-0 rounded-full {{ $resultDotStyles[$slice['key']] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                                            <span class="truncate">{{ $slice['label'] }}</span>
                                        </span>
                                        <span class="font-semibold text-slate-900 tabular-nums dark:text-white">{{ $slice['count'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- A. Project overview --}}
        <section aria-labelledby="overview-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6">
                <h2 id="overview-heading" class="text-sm font-semibold text-slate-900 dark:text-white">Overview</h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">How this project is described and who administers it.</p>
            </div>

            <dl class="grid gap-x-8 gap-y-5 px-5 py-5 sm:grid-cols-2 sm:px-6">
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Description</dt>
                    <dd class="mt-1.5 text-sm leading-relaxed text-slate-700 dark:text-slate-300">{{ $project->description ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Designated administrator</dt>
                    <dd class="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                        @if ($owner)
                            <span aria-hidden="true" class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ mb_strtoupper(mb_substr(trim((string) $owner->name), 0, 1)) ?: 'U' }}</span>
                            {{ $owner->name }}
                            @if ($ownerDeactivated)
                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">Deactivated</span>
                            @endif
                        @else
                            <span class="text-slate-400 dark:text-slate-500">No admin assigned</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Ownership assignment</dt>
                    <dd class="mt-1.5">
                        @if ($owner && ! $ownerDeactivated)
                            <x-projects.ownership-badge :state="$project->owner_assignment_type" />
                        @elseif ($ownerDeactivated)
                            <span class="text-sm text-slate-500 dark:text-slate-400">Retained — owner is deactivated</span>
                        @else
                            <x-projects.ownership-badge state="none" />
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Automatic owner assignment</dt>
                    <dd class="mt-1.5 text-sm">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ ($project->auto_assign_representative_owner) ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400' : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ ($project->auto_assign_representative_owner) ? 'Enabled' : 'Disabled' }}
                        </span>
                    </dd>
                </div>
            </dl>
        </section>

        @if ($report)
            @php
                $runStatusStyles = [
                    'open' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
                    'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
                    'aborted' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
                ];
                $rows = $report['rows'];
                $showDefectColumn = $rows->isNotEmpty() && $rows->first()['open_defects'] !== null;
            @endphp

            <section aria-labelledby="project-runs-heading" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="project-runs-heading" class="text-base font-semibold text-slate-900 dark:text-white">Test runs</h2>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Per-run result counts and pass rate for this project.</p>
                    </div>

                    <a
                        href="{{ route('projects.report.export', $project) }}"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Download CSV
                    </a>
                </div>

                @if ($summary['runs'] === 0)
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <x-empty-state heading="No test runs yet" description="Start a run from the testing workspace to build a report." />
                    </div>
                @else
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <caption class="sr-only">Test runs with per-result counts and pass rate</caption>
                                <thead class="sticky top-0 z-10 bg-white dark:bg-slate-900">
                                    <tr class="border-b border-slate-200 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-slate-800 dark:text-slate-500">
                                        <th scope="col" class="px-4 py-3">TR-#</th>
                                        <th scope="col" class="px-4 py-3">Name</th>
                                        <th scope="col" class="px-4 py-3">Status</th>
                                        <th scope="col" class="px-4 py-3">Started</th>
                                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">Completed</th>
                                        <th scope="col" class="px-4 py-3 text-right">Cases</th>
                                        <th scope="col" class="px-4 py-3 text-right">Passed</th>
                                        <th scope="col" class="px-4 py-3 text-right">Failed</th>
                                        <th scope="col" class="hidden px-4 py-3 text-right md:table-cell">Blocked</th>
                                        <th scope="col" class="hidden px-4 py-3 text-right md:table-cell">Skipped</th>
                                        <th scope="col" class="hidden px-4 py-3 text-right lg:table-cell">Not run</th>
                                        <th scope="col" class="px-4 py-3 text-right">Pass rate</th>
                                        @if ($showDefectColumn)
                                            <th scope="col" class="px-4 py-3 text-right">Open defects</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($rows as $row)
                                        <tr class="text-slate-700 transition-colors hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800/50">
                                            <td class="whitespace-nowrap px-4 py-3 font-medium">
                                                <a
                                                    href="{{ route('projects.test-runs.show', [$project, $row['run']]) }}"
                                                    class="rounded font-mono text-xs text-indigo-600 transition-colors hover:text-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400"
                                                >
                                                    {{ $row['run']->displayKey() }}
                                                </a>
                                            </td>
                                            <td class="max-w-xs truncate px-4 py-3 text-slate-900 dark:text-white">{{ $row['run']->name }}</td>
                                            <td class="whitespace-nowrap px-4 py-3">
                                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $runStatusStyles[$row['run']->status] ?? $runStatusStyles['open'] }}">
                                                    {{ ucfirst($row['run']->status) }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                                <x-local-time :at="$row['run']->started_at" fallback="—" />
                                            </td>
                                            <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-slate-500 lg:table-cell dark:text-slate-400">
                                                <x-local-time :at="$row['run']->completed_at" fallback="—" />
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['cases'] }}</td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['passed'] }}</td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['failed'] }}</td>
                                            <td class="hidden px-4 py-3 text-right tabular-nums md:table-cell">{{ $row['blocked'] }}</td>
                                            <td class="hidden px-4 py-3 text-right tabular-nums md:table-cell">{{ $row['skipped'] }}</td>
                                            <td class="hidden px-4 py-3 text-right tabular-nums lg:table-cell">{{ $row['not_run'] }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">{{ $row['pass_rate'] ?? '—' }}</td>
                                            @if ($showDefectColumn)
                                                <td class="px-4 py-3 text-right tabular-nums">{{ $row['open_defects'] }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-200 dark:border-slate-800">
                            <x-pagination :paginator="$report['runs']" label="test runs" />
                        </div>
                    </div>
                @endif
            </section>
        @endif

        {{-- B. Project members --}}
        <section aria-labelledby="members-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="members-heading" class="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
                        Members
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $members->total() }}</span>
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">People assigned to this project and their project roles.</p>
                </div>
                @if ($can['add_member'] ?? false)
                    <button type="button" data-dialog-target="dialog-add-member" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        Add member
                    </button>
                @endif
            </div>

                @if ($members->isNotEmpty())
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[720px] text-left text-sm">
                            <caption class="sr-only">Project members</caption>
                            <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                                <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    <th scope="col" class="px-5 py-3">Member</th>
                                    <th scope="col" class="px-5 py-3">Email</th>
                                    <th scope="col" class="px-5 py-3">Job title</th>
                                    <th scope="col" class="px-5 py-3">Project role</th>
                                    @if (($can['change_member_role'] ?? false) || ($can['remove_member'] ?? false))
                                        <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($members as $member)
                                    @php
                                        // Pivot exposes role_id; the project-roles map is
                                        // keyed by id and provided by the controller.
                                        $roleName = $projectRoles->get($member->pivot->role_id)?->name ?? '—';
                                        $jobTitle = $member->job_title ?? $member->department ?? null;
                                    @endphp
                                    <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                        <td class="px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ mb_strtoupper(mb_substr(trim((string) $member->name), 0, 1)) ?: 'U' }}</span>
                                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $member->name }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $member->email }}</td>
                                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $jobTitle ?? '—' }}</td>
                                        <td class="px-5 py-4 font-medium text-slate-700 dark:text-slate-300">{{ $roleName }}</td>
                                        @if (($can['change_member_role'] ?? false) || ($can['remove_member'] ?? false))
                                            <td class="px-5 py-4">
                                                <div class="flex justify-end gap-1">
                                                    @if ($can['change_member_role'] ?? false)
                                                        <button type="button" data-dialog-target="dialog-change-role" data-member-key="{{ $member->id }}" data-member-name="{{ $member->name }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 transition-colors hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400 dark:hover:bg-indigo-500/10">Change role</button>
                                                    @endif
                                                    @if ($can['remove_member'] ?? false)
                                                        <button type="button" data-dialog-target="dialog-remove-member" data-member-key="{{ $member->id }}" data-member-name="{{ $member->name }}" class="inline-flex min-h-9 items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:text-rose-400 dark:hover:bg-rose-500/10">Remove</button>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Stacked rows for narrow screens; the table scrolls sideways otherwise. --}}
                    <ul role="list" class="divide-y divide-slate-100 dark:divide-slate-800 md:hidden">
                        @foreach ($members as $member)
                            @php
                                $mobileRoleName = $projectRoles->get($member->pivot->role_id)?->name ?? '—';
                                $mobileJobTitle = $member->job_title ?? $member->department ?? null;
                            @endphp
                            <li class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ mb_strtoupper(mb_substr(trim((string) $member->name), 0, 1)) ?: 'U' }}</span>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $member->name }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $member->email }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $mobileJobTitle ?? '—' }}</p>
                                        <p class="pt-1 text-xs font-medium text-slate-700 dark:text-slate-300">{{ $mobileRoleName }}</p>
                                    </div>
                                </div>
                                @if (($can['change_member_role'] ?? false) || ($can['remove_member'] ?? false))
                                    <div class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                        @if ($can['change_member_role'] ?? false)
                                            <button type="button" data-dialog-target="dialog-change-role" data-member-key="{{ $member->id }}" data-member-name="{{ $member->name }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Change role</button>
                                        @endif
                                        @if ($can['remove_member'] ?? false)
                                            <button type="button" data-dialog-target="dialog-remove-member" data-member-key="{{ $member->id }}" data-member-name="{{ $member->name }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-2 text-sm font-semibold text-rose-600 shadow-sm transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10">Remove</button>
                                        @endif
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($members->hasPages())
                        <div class="border-t border-slate-200 dark:border-slate-800">
                            <x-pagination :paginator="$members" label="members" />
                        </div>
                    @endif
                @else
                    <x-empty-state heading="No members" description="Members assigned to this project will appear here." />
                @endif
        </section>

        {{-- C + D. Ownership information and management actions --}}
        <section aria-labelledby="ownership-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    @if ($owner)
                        <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ mb_strtoupper(mb_substr(trim((string) $owner->name), 0, 1)) ?: 'U' }}</span>
                        <div>
                            <h2 id="ownership-heading" class="text-sm font-semibold text-slate-900 dark:text-white">Ownership</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $owner->name }}{{ $ownerDeactivated ? ' — deactivated account' : ' · '.$owner->email }}</p>
                        </div>
                    @else
                        <div>
                            <h2 id="ownership-heading" class="text-sm font-semibold text-slate-900 dark:text-white">Ownership</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">No admin assigned. This project currently has no designated administrator.</p>
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($owner && ! $ownerDeactivated)
                        <x-projects.ownership-badge :state="$project->owner_assignment_type" />
                    @elseif ($ownerDeactivated)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">Deactivated</span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                        Auto-assignment: {{ ($project->auto_assign_representative_owner) ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 bg-slate-50/60 px-5 py-4 dark:bg-slate-950/40 sm:px-6">
                @if (! $owner && ($can['assign_owner'] ?? false))
                    <button type="button" data-dialog-target="dialog-assign-owner" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Assign owner</button>
                @endif
                @if ($can['transfer_owner'] ?? false)
                    <button type="button" data-dialog-target="dialog-transfer-owner" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Transfer owner</button>
                @endif
                @if ($owner && ! $ownerDeactivated && ($can['change_assignment_type'] ?? false))
                    <button type="button" data-dialog-target="dialog-assignment-type" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Change assignment type</button>
                @endif
                @if ($can['toggle_auto_assignment'] ?? false)
                    <button type="button" data-dialog-target="dialog-auto-assignment" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Automatic assignment&hellip;</button>
                @endif
                @if ($owner && ($can['unassign_owner'] ?? false))
                    <button type="button" data-dialog-target="dialog-unassign-owner" class="inline-flex min-h-11 items-center rounded-lg border border-rose-200 px-3.5 py-2 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 sm:ml-auto dark:border-rose-900/70 dark:text-rose-400 dark:hover:bg-rose-500/10">Unassign owner</button>
                @endif
            </div>

            @if ($owner && $project->owner_assignment_type === 'temporary')
                <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400 sm:px-6">
                    Temporary ownership remains in effect until changed. There is no automatic expiration.
                </p>
            @endif
        </section>
    </div>

    @if ($report)
        {{-- Scoped server-side to this project and rendered only for run viewers. --}}
        <script type="application/json" id="project-chart-data">{!! json_encode([
            'results' => array_values(array_filter(
                $report['summary']['results'],
                fn (array $slice): bool => $slice['count'] > 0,
            )),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @endif

    {{-- ================================================================
         Mutation dialogs — all POST to existing backend routes.
         Field names match the backend contract: user_id, role_id,
         assignment_type, enabled, reason (max 500). Change-role and
         remove-member carry the target as the {member} route param, so
         their forms use a server-side URL template rewritten by the
         script. All dialogs stay in the DOM and are CSS-hidden.
    ================================================================= --}}

    @if ($can['add_member'] ?? false)
        <x-projects.dialogs.add-member :project="$project" :eligible-users="$eligibleUsers" :project-roles="$projectRoles" />
    @endif
    @if ($can['change_member_role'] ?? false)
        <x-projects.dialogs.change-role :project="$project" :project-roles="$projectRoles" />
    @endif
    @if ($can['remove_member'] ?? false)
        <x-projects.dialogs.remove-member :project="$project" />
    @endif
    @if ($can['assign_owner'] ?? false)
        <x-projects.dialogs.assign-owner :project="$project" :eligible-owners="$eligibleOwners" />
    @endif
    @if ($can['transfer_owner'] ?? false)
        <x-projects.dialogs.transfer-owner :project="$project" :eligible-owners="$eligibleOwners" />
    @endif
    @if ($can['unassign_owner'] ?? false)
        <x-projects.dialogs.unassign-owner :project="$project" />
    @endif
    @if ($can['change_assignment_type'] ?? false)
        <x-projects.dialogs.assignment-type :project="$project" />
    @endif
    @if ($can['toggle_auto_assignment'] ?? false)
        <x-projects.dialogs.auto-assignment :project="$project" />
    @endif

@endsection
