@props([
    'project',
    'suites',
    'canManage' => false,
])

{{-- Suite browser plus creation form. Every submitting form carries
     dialog=test-suites so a validation failure reopens this dialog. --}}
<x-dialog
    id="dialog-test-suites"
    context="test-suites"
    title="Test suites"
    description="Choose a suite to open its cases, or create a new one."
>
    @if ($errors->any() && old('dialog') === 'test-suites')
        <div role="alert" class="mb-4 rounded-lg border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($suites->isEmpty())
        <p class="text-sm text-slate-500 dark:text-slate-400">No suites yet. Create the first one below.</p>
    @else
        <ul class="-mx-2 max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
            @foreach ($suites as $suite)
                <li class="px-2 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a
                            href="{{ route('projects.testing.index', ['project' => $project, 'suite' => $suite->id]) }}"
                            class="min-w-0 truncate rounded text-sm font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                        >
                            {{ $suite->name }}
                        </a>
                        <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                            {{ $suite->test_cases_count }} {{ Str::plural('case', $suite->test_cases_count) }}
                        </span>
                    </div>

                    @if ($suite->description)
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $suite->description }}</p>
                    @endif

                    @if ($canManage)
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <details class="group">
                                <summary class="cursor-pointer rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:text-slate-200">Edit</summary>
                                <form method="POST" action="{{ route('projects.test-suites.update', [$project, $suite]) }}" class="mt-2 space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="dialog" value="test-suites">
                                    <input type="text" name="name" value="{{ $suite->name }}" required maxlength="255" aria-label="Suite name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <textarea name="description" rows="2" maxlength="2000" aria-label="Suite description" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ $suite->description }}</textarea>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">Save suite</button>
                                </form>
                            </details>

                            @if ($suite->test_cases_count === 0)
                                <form
                                    method="POST"
                                    action="{{ route('projects.test-suites.destroy', [$project, $suite]) }}"
                                    data-confirm-delete
                                    data-confirm-title="Delete this suite?"
                                    data-confirm-text="{{ $suite->name }} is empty, so nothing else is affected."
                                    data-confirm-button="Delete suite"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg text-xs font-medium text-red-600 hover:text-red-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 dark:text-red-400">Delete</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('projects.test-suites.store', $project) }}" class="mt-4 space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800">
            @csrf
            <input type="hidden" name="dialog" value="test-suites">

            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">New suite</h3>

            <div>
                <label for="new-suite-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</label>
                <input id="new-suite-name" type="text" name="name" value="{{ old('dialog') === 'test-suites' ? old('name') : '' }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
            </div>

            <div>
                <label for="new-suite-description" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Description</label>
                <textarea id="new-suite-description" name="description" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('dialog') === 'test-suites' ? old('description') : '' }}</textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-1">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Create suite</button>
            </div>
        </form>
    @endif
</x-dialog>
