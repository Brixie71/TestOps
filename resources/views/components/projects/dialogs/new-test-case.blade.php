@props([
    'project',
    'suite',
    'rows' => 5,
])

{{-- Case authoring moves off the page: the form opens from the header button
     and carries dialog=new-test-case so a validation failure reopens it. --}}
<x-dialog
    id="dialog-new-case"
    context="new-test-case"
    title="New case in {{ $suite->name }}"
    description="The case is added to this suite with an ordered set of steps."
>
    <form method="POST" action="{{ route('projects.test-cases.store', $project) }}" class="space-y-3">
        @csrf
        <input type="hidden" name="dialog" value="new-test-case">
        <input type="hidden" name="test_suite_id" value="{{ $suite->id }}">

        @if ($errors->any() && old('dialog') === 'new-test-case')
            <div role="alert" class="rounded-lg border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="new-case-title" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Title</label>
                <input id="new-case-title" type="text" name="title" value="{{ old('dialog') === 'new-test-case' ? old('title') : '' }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
            </div>
            <div>
                <label for="new-case-status" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</label>
                <select id="new-case-status" name="status" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    @foreach (\App\Models\TestCase::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('dialog') === 'new-test-case' && old('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="new-case-severity" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Severity</label>
                <select id="new-case-severity" name="severity" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    @foreach (\App\Models\TestCase::SEVERITIES as $severity)
                        <option value="{{ $severity }}" @selected(old('dialog') === 'new-test-case' ? old('severity') === $severity : $severity === \App\Models\TestCase::SEVERITY_MAJOR)>{{ ucfirst($severity) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="new-case-description" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Description</label>
                <textarea id="new-case-description" name="description" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('dialog') === 'new-test-case' ? old('description') : '' }}</textarea>
            </div>
        </div>

        @include('projects.testing._steps', [
            'prefix' => 'new-case',
            'steps' => collect(),
            'rows' => $rows,
        ])

        <div class="flex justify-end gap-2.5 pt-1">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
            <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">Create case</button>
        </div>
    </form>
</x-dialog>
