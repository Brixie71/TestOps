@extends('layouts.app')

@section('title', 'Defects | '.$project->name)

@section('content')
    @php
        $statusStyles = [
            'open' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
            'in_progress' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'resolved' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'closed' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
            'wont_fix' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400',
        ];
        $statusLabels = [
            'open' => 'Open',
            'in_progress' => 'In progress',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
            'wont_fix' => "Won't fix",
        ];
        $statusDots = [
            'open' => 'bg-amber-500',
            'in_progress' => 'bg-sky-500',
            'resolved' => 'bg-emerald-500',
            'closed' => 'bg-slate-400',
            'wont_fix' => 'bg-red-500',
        ];
        $severityStyles = [
            'blocker' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-900/70 dark:bg-red-500/15 dark:text-red-300',
            'critical' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400',
            'major' => 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900/70 dark:bg-orange-500/10 dark:text-orange-400',
            'minor' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400',
            'trivial' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
        ];
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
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
                        <li aria-current="page" class="text-slate-700 dark:text-slate-300">Defects</li>
                    </ol>
                </nav>

                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Defects</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Track, triage, and resolve everything that went wrong during runs.
                </p>
            </div>

            <a
                href="{{ route('projects.testing.index', $project) }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 sm:mt-7"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
                Testing workspace
            </a>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($canManage)
            <details class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800/50 sm:px-6 [&::-webkit-details-marker]:hidden">
                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                        </span>
                        Report a defect
                    </span>
                    <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </summary>

                <form method="POST" action="{{ route('projects.defects.store', $project) }}" class="border-t border-slate-200 px-5 py-5 dark:border-slate-800 sm:px-6">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="new-defect-title" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Title</label>
                            <input id="new-defect-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Short, specific summary of the problem" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition-colors focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-500">
                        </div>
                        <div>
                            <label for="new-defect-severity" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Severity</label>
                            <select id="new-defect-severity" name="severity" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                @foreach (\App\Models\Defect::SEVERITIES as $severity)
                                    <option value="{{ $severity }}" @selected(old('severity', \App\Models\Defect::SEVERITY_MAJOR) === $severity)>{{ ucfirst($severity) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="new-defect-result" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Linked result</label>
                            <select id="new-defect-result" name="test_result_id" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                <option value="">No linked result</option>
                                @foreach ($results as $result)
                                    <option value="{{ $result->id }}" @selected((string) old('test_result_id') === (string) $result->id)>
                                        {{ $result->runCase->run->displayKey() }} · {{ $result->runCase->title }} ({{ str_replace('_', ' ', $result->status) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="new-defect-description" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Description</label>
                            <textarea id="new-defect-description" name="description" rows="3" maxlength="5000" placeholder="What happened, what you expected, and how to reproduce it" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition-colors focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-500">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                            Report defect
                        </button>
                    </div>
                </form>
            </details>
        @endif

        @if ($defects->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <x-empty-state heading="No defects yet" description="{{ $canManage ? 'Report the first defect above.' : 'No defects have been reported for this project.' }}" />
            </div>
        @else
            <ul class="space-y-4">
                @foreach ($defects as $defect)
                    <li id="defect-{{ $defect->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-4 sm:px-6">
                            <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $defect->displayKey() }}</span>
                            <h2 class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $defect->title }}</h2>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $statusStyles[$defect->status] ?? $statusStyles['open'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $statusDots[$defect->status] ?? $statusDots['open'] }}" aria-hidden="true"></span>
                                {{ $statusLabels[$defect->status] ?? ucfirst($defect->status) }}
                            </span>
                            <span class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $severityStyles[$defect->severity] ?? $severityStyles['major'] }}">
                                {{ ucfirst($defect->severity) }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-5 py-2.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400 sm:px-6">
                            @if ($defect->reporter)
                                <span>Reported by <span class="font-medium text-slate-700 dark:text-slate-300">{{ $defect->reporter->name }}</span></span>
                                <span aria-hidden="true">·</span>
                            @endif
                            <span>Updated <x-local-time :at="$defect->updated_at" /></span>
                            @if ($defect->testResult)
                                <span aria-hidden="true">·</span>
                                <span>
                                    Traced to
                                    <a href="{{ route('projects.test-runs.show', [$project, $defect->testResult->runCase->test_run_id]) }}" class="font-medium text-indigo-600 underline-offset-2 transition-colors hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400">
                                        {{ $defect->testResult->runCase->run->displayKey() }} &middot; {{ $defect->testResult->runCase->title }}
                                    </a>
                                </span>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300">{{ $defect->description ?: '—' }}</p>
                        </div>

                        @if ($canManage)
                            <div class="border-t border-slate-200 bg-slate-50/60 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/40 sm:px-6">
                                <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-start">
                                    <details class="group w-full sm:w-auto">
                                        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg text-xs font-semibold text-indigo-600 transition-colors hover:text-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300 [&::-webkit-details-marker]:hidden">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                            Edit details
                                        </summary>
                                        <form method="POST" action="{{ route('projects.defects.update', [$project, $defect]) }}" class="mt-3 w-full space-y-3 sm:w-96">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label for="defect-{{ $defect->id }}-title" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Title</label>
                                                <input id="defect-{{ $defect->id }}-title" type="text" name="title" value="{{ $defect->title }}" required maxlength="255" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                            </div>
                                            <div>
                                                <label for="defect-{{ $defect->id }}-severity" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Severity</label>
                                                <select id="defect-{{ $defect->id }}-severity" name="severity" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                    @foreach (\App\Models\Defect::SEVERITIES as $severity)
                                                        <option value="{{ $severity }}" @selected($defect->severity === $severity)>{{ ucfirst($severity) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="defect-{{ $defect->id }}-result" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Linked result</label>
                                                <select id="defect-{{ $defect->id }}-result" name="test_result_id" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                    <option value="">No linked result</option>
                                                    @foreach ($results as $result)
                                                        <option value="{{ $result->id }}" @selected($defect->test_result_id === $result->id)>
                                                            {{ $result->runCase->run->displayKey() }} · {{ $result->runCase->title }} ({{ str_replace('_', ' ', $result->status) }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="defect-{{ $defect->id }}-description" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Description</label>
                                                <textarea id="defect-{{ $defect->id }}-description" name="description" rows="3" maxlength="5000" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ $defect->description }}</textarea>
                                            </div>
                                            <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">Save details</button>
                                        </form>
                                    </details>

                                    <form method="POST" action="{{ route('projects.defects.status.update', [$project, $defect]) }}" class="flex w-full items-end gap-2 sm:ml-auto sm:w-auto">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label for="defect-{{ $defect->id }}-status" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Status</label>
                                            <select id="defect-{{ $defect->id }}-status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                @foreach (\App\Models\Defect::STATUSES as $status)
                                                    <option value="{{ $status }}" @selected($defect->status === $status)>{{ $statusLabels[$status] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-500 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">Update status</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
