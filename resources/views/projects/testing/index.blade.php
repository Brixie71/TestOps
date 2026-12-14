@extends('layouts.app')

@section('title', 'Testing | '.$project->name)

@section('content')
    @php
        $statusStyles = [
            'draft' => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
            'active' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400',
            'deprecated' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400',
        ];
        $severityStyles = [
            'blocker' => ['border-red-300 bg-red-100 text-red-800 dark:border-red-900/70 dark:bg-red-500/15 dark:text-red-300', 'bg-red-500'],
            'critical' => ['border-red-200 bg-red-50 text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400', 'bg-red-500'],
            'major' => ['border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900/70 dark:bg-orange-500/10 dark:text-orange-400', 'bg-orange-500'],
            'minor' => ['border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/70 dark:bg-sky-500/10 dark:text-sky-400', 'bg-sky-500'],
            'trivial' => ['border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400', 'bg-slate-400'],
        ];
        $stepRows = 5;
        $attachmentLimitMb = (int) (\App\Models\TestCaseAttachment::MAX_SIZE_KB / 1024);
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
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
                        <li aria-current="page" class="text-slate-700 dark:text-slate-300">Testing</li>
                    </ol>
                </nav>

                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Testing workspace</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Organize cases into suites and keep steps, expectations, and attachments up to date.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:mt-7">
                <button
                    type="button"
                    data-dialog-target="dialog-test-suites"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Suites
                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $suites->count() }}</span>
                </button>

                @if ($canManage && $selectedSuite)
                    <button
                        type="button"
                        data-dialog-target="dialog-new-case"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        New case
                    </button>
                @endif

                <a
                    href="{{ route('projects.test-runs.index', $project) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Test runs
                </a>

                <a
                    href="{{ route('projects.defects.index', $project) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Defects
                </a>
            </div>
        </header>

        @if ($errors->any() && ! old('dialog'))
            <div role="alert" class="rounded-lg border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Cases --}}
        <section aria-labelledby="cases-heading" class="space-y-4">
            @if ($selectedSuite === null)
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-empty-state heading="No suite selected" description="{{ $canManage ? 'Create a suite first, then add cases to it.' : 'This project has no test suites yet.' }}" />
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex min-w-0 flex-wrap items-center gap-2.5">
                        <h2 id="cases-heading" class="truncate text-base font-semibold text-slate-900 dark:text-white">{{ $selectedSuite->name }}</h2>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            {{ $cases->count() }} {{ Str::plural('case', $cases->count()) }}
                        </span>
                    </div>

                    <button
                        type="button"
                        data-dialog-target="dialog-test-suites"
                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                    >
                        Change suite
                    </button>
                </div>

                @if ($cases->isEmpty())
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <x-empty-state heading="No cases in this suite" description="{{ $canManage ? 'Use New case to add the first one.' : 'No cases have been authored yet.' }}" />
                    </div>
                @else
                    <ul class="space-y-4">
                        @foreach ($cases as $case)
                            @php
                                $severity = $severityStyles[$case->severity] ?? $severityStyles['major'];
                            @endphp
                            <li class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $case->title }}</h3>
                                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ $case->displayKey() }}</span>
                                                <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">·</span>
                                                <span class="tabular-nums">{{ $case->attachments->count() }} {{ Str::plural('attachment', $case->attachments->count()) }}</span>
                                                @if ($case->author)
                                                    <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">·</span>
                                                    <span>By {{ $case->author->name }}</span>
                                                @endif
                                                <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">·</span>
                                                <span>Updated <x-local-time :at="$case->updated_at" /></span>
                                            </p>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-2">
                                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $statusStyles[$case->status] ?? $statusStyles['draft'] }}">{{ ucfirst($case->status) }}</span>
                                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $severity[0] }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $severity[1] }}" aria-hidden="true"></span>
                                                {{ ucfirst($case->severity) }}
                                            </span>

                                            @if ($canManage)
                                                <form
                                                    method="POST"
                                                    action="{{ route('projects.test-cases.destroy', [$project, $case]) }}"
                                                    data-confirm-delete
                                                    data-confirm-title="Delete this case?"
                                                    data-confirm-text="{{ $case->displayKey() }} and its steps are removed. Cases already frozen into a run are kept there."
                                                    data-confirm-button="Delete case"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center rounded-lg p-2 text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                    >
                                                        <span class="sr-only">Delete case</span>
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($case->description)
                                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $case->description }}</p>
                                    @endif
                                </div>

                                <div class="px-5 py-4">
                                    @if ($case->steps->isEmpty())
                                        <p class="text-sm text-slate-400 dark:text-slate-500">No steps recorded.</p>
                                    @else
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full text-left text-sm">
                                                <caption class="sr-only">Steps for {{ $case->title }}</caption>
                                                <thead>
                                                    <tr class="text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                                        <th scope="col" class="w-10 py-1 font-semibold">#</th>
                                                        <th scope="col" class="py-1 font-semibold">Action</th>
                                                        <th scope="col" class="py-1 font-semibold">Expected result</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    @foreach ($case->steps as $step)
                                                        <tr>
                                                            <td class="py-2 pr-3 align-top font-mono text-xs text-slate-400 dark:text-slate-500">{{ $step->position }}</td>
                                                            <td class="py-2 pr-3 align-top text-slate-700 dark:text-slate-300">{{ $step->action }}</td>
                                                            <td class="py-2 align-top text-slate-500 dark:text-slate-400">{{ $step->expected_result ?? '—' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>

                                @if ($case->attachments->isNotEmpty() || $canManage)
                                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Attachments</h4>

                                        @if ($case->attachments->isEmpty())
                                            <p class="mt-2 text-sm text-slate-400 dark:text-slate-500">No files attached.</p>
                                        @else
                                            <ul class="mt-2 divide-y divide-slate-100 dark:divide-slate-800">
                                                @foreach ($case->attachments as $attachment)
                                                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                                        <div class="min-w-0">
                                                            <a
                                                                href="{{ route('projects.test-cases.attachments.download', [$project, $case, $attachment]) }}"
                                                                class="block truncate text-sm font-medium text-indigo-600 hover:text-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400"
                                                            >
                                                                {{ $attachment->original_name }}
                                                            </a>
                                                            <p class="text-xs text-slate-400 dark:text-slate-500">
                                                                {{ $attachment->displaySize() }}
                                                                @if ($attachment->uploader)
                                                                    · {{ $attachment->uploader->name }}
                                                                @endif
                                                                · <x-local-time :at="$attachment->created_at" />
                                                            </p>
                                                        </div>

                                                        @if ($canManage)
                                                            <form
                                                                method="POST"
                                                                action="{{ route('projects.test-cases.attachments.destroy', [$project, $case, $attachment]) }}"
                                                                data-confirm-delete
                                                                data-confirm-title="Remove this file?"
                                                                data-confirm-text="{{ $attachment->original_name }} is deleted from this case."
                                                                data-confirm-button="Remove file"
                                                            >
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:text-red-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 dark:text-red-400">Remove</button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif

                                        @if ($canManage)
                                            <form
                                                method="POST"
                                                action="{{ route('projects.test-cases.attachments.store', [$project, $case]) }}"
                                                enctype="multipart/form-data"
                                                class="mt-3 space-y-2"
                                            >
                                                @csrf
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <input
                                                        type="file"
                                                        name="file"
                                                        required
                                                        accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.csv"
                                                        data-max-bytes="{{ \App\Models\TestCaseAttachment::MAX_SIZE_KB * 1024 }}"
                                                        aria-label="Attachment file"
                                                        class="block w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 file:mr-3 file:rounded-md file:border-0 file:bg-slate-900 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:file:bg-white dark:file:text-slate-900"
                                                    >
                                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">Upload</button>
                                                </div>
                                                <p class="text-xs text-slate-400 dark:text-slate-500">Images, PDF, text or CSV up to {{ $attachmentLimitMb }} MB.</p>
                                            </form>
                                        @endif
                                    </div>
                                @endif

                                @if ($canManage)
                                    <div class="border-t border-slate-200 dark:border-slate-800">
                                        <details class="group">
                                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-5 py-3 text-xs font-semibold text-indigo-600 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400 dark:hover:bg-slate-800/50 [&::-webkit-details-marker]:hidden">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                    Edit details
                                                </span>
                                                <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </summary>
                                            <form method="POST" action="{{ route('projects.test-cases.update', [$project, $case]) }}" class="space-y-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                                                @csrf
                                                @method('PATCH')
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <div class="sm:col-span-2">
                                                        <label for="case-{{ $case->id }}-title" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Title</label>
                                                        <input id="case-{{ $case->id }}-title" type="text" name="title" value="{{ $case->title }}" required maxlength="255" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                    </div>
                                                    <div>
                                                        <label for="case-{{ $case->id }}-status" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Status</label>
                                                        <select id="case-{{ $case->id }}-status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                            @foreach (\App\Models\TestCase::STATUSES as $status)
                                                                <option value="{{ $status }}" @selected($case->status === $status)>{{ ucfirst($status) }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label for="case-{{ $case->id }}-severity" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Severity</label>
                                                        <select id="case-{{ $case->id }}-severity" name="severity" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                            @foreach (\App\Models\TestCase::SEVERITIES as $severityOption)
                                                                <option value="{{ $severityOption }}" @selected($case->severity === $severityOption)>{{ ucfirst($severityOption) }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="sm:col-span-2">
                                                        <label for="case-{{ $case->id }}-description" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Description</label>
                                                        <textarea id="case-{{ $case->id }}-description" name="description" rows="2" maxlength="5000" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ $case->description }}</textarea>
                                                    </div>
                                                </div>

                                                @include('projects.testing._steps', [
                                                    'prefix' => 'case-'.$case->id,
                                                    'steps' => $case->steps,
                                                    'rows' => $stepRows,
                                                ])

                                                <div class="flex justify-end border-t border-slate-200 pt-3 dark:border-slate-800">
                                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">Save case</button>
                                                </div>
                                            </form>
                                        </details>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </section>
    </div>

    <x-projects.dialogs.test-suites :project="$project" :suites="$suites" :can-manage="$canManage" />

    @if ($canManage && $selectedSuite)
        <x-projects.dialogs.new-test-case :project="$project" :suite="$selectedSuite" :rows="$stepRows" />
    @endif
@endsection
