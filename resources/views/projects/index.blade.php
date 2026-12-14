@extends('layouts.app')

@section('title', 'Projects | TestOps')

@section('content')
    @php
        // Explicit guards: PHP treats the string '0' as falsy (regression lesson
        // from the User Directory). Pagination preserves filters via withQueryString().
        $hasFilters = ($search !== null && $search !== '')
            || $status !== null
            || ($sort !== null && $direction !== null)
            || $perPage !== 20;
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        {{-- Page header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 id="projects-heading" class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Projects</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Group test cases into suites, run them, and track defects for every product you test.
                </p>
            </div>

            @can('create', App\Models\Project::class)
                <a
                    href="{{ route('projects.create') }}"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    New project
                </a>
            @endcan
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Search, filters, and sorting controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('projects.index') }}" role="search" class="space-y-3">
                    {{-- Row 1 — search --}}
                    <div class="relative">
                        <label for="project-search" class="sr-only">Search projects by name or code</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="project-search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search by name or code..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    {{-- Row 2 — filters, sorting, actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <x-settings.filter-select name="status" label="Filter by status" class="w-40">
                            <option value="">All statuses</option>
                            @foreach ($statusOptions as $statusOption)
                                <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ Str::headline($statusOption) }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <x-settings.filter-select name="sort" label="Sort projects by" class="w-48">
                            <option value="" @selected($sort === null)>Default order</option>
                            <option value="name" @selected($sort === 'name')>Sort: Project name</option>
                            <option value="owner" @selected($sort === 'owner')>Sort: Administrator</option>
                        </x-settings.filter-select>

                        <x-settings.filter-select name="direction" label="Sort direction" class="w-32">
                            <option value="asc" @selected($direction !== 'desc')>Ascending</option>
                            <option value="desc" @selected($direction === 'desc')>Descending</option>
                        </x-settings.filter-select>

                        <input type="hidden" name="per_page" value="{{ $perPage }}">

                        <div class="flex items-center gap-2 sm:ml-auto">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                                Apply filters
                            </button>

                            @if ($hasFilters)
                                <a href="{{ route('projects.index') }}" class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if ($projects->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($hasFilters)
                    <x-empty-state heading="No matching projects" description="No projects match the current search or filters. Try a different name, code, or status, or clear the filters to see everything.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('projects.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                Clear search
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state heading="No projects yet" description="Projects will appear here once they are created or shared with you.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Project directory</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $projects->firstItem() ?? 0 }}&ndash;{{ $projects->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $projects->total() }}</span>
                            {{ Str::plural('project', $projects->total()) }}
                        </p>

                        <form method="GET" action="{{ route('projects.index') }}" class="flex items-center gap-2">
                            @foreach (request()->except(['per_page', 'page']) as $name => $value)
                                @if (is_scalar($value))
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="per-page" class="text-xs font-medium text-slate-500 dark:text-slate-400">Rows per page</label>
                            <select
                                id="per-page"
                                name="per_page"
                                onchange="this.form.submit()"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white py-1.5 pr-7 pl-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                            >
                                @foreach ($perPageOptions as $option)
                                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto border-t border-slate-200 dark:border-slate-800 md:block">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Projects you have access to</caption>
                    <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            <th scope="col" class="px-5 py-3" @if ($sort === 'name' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Project</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3" @if ($sort === 'owner' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Administrator</th>
                            <th scope="col" class="hidden px-5 py-3 xl:table-cell">Description</th>
                            <th scope="col" class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($projects as $project)
                            @php
                                $owner = $project->owner;
                                $ownerDeactivated = $owner && method_exists($owner, 'trashed') && $owner->trashed();
                                $initial = $owner ? (mb_strtoupper(mb_substr(trim((string) $owner->name), 0, 1)) ?: 'U') : null;
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td class="px-5 py-4">
                                    <a
                                        href="{{ route('projects.show', $project) }}"
                                        class="rounded font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                    >
                                        {{ $project->name }}
                                    </a>
                                    <span class="mt-1 block">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                            {{ $project->code }}
                                        </span>
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <x-status-badge :status="$project->status" />
                                </td>
                                <td class="px-5 py-4">
                                    @if ($owner)
                                        <div class="flex items-center gap-2.5">
                                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $initial }}</span>
                                            <span class="font-medium text-slate-900 dark:text-slate-100">{{ $owner->name }}</span>
                                        </div>
                                        <div class="mt-1.5">
                                            @if ($ownerDeactivated)
                                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">
                                                    Deactivated
                                                </span>
                                            @else
                                                <x-projects.ownership-badge :state="$project->owner_assignment_type" />
                                            @endif
                                        </div>
                                    @else
                                        <x-projects.ownership-badge state="none" />
                                    @endif
                                </td>
                                <td class="hidden max-w-xs px-5 py-4 xl:table-cell">
                                    <p class="line-clamp-2 text-slate-600 dark:text-slate-400">{{ $project->description ?? '—' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('projects.show', $project) }}"
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 transition-colors hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-300"
                                            aria-label="View {{ $project->name }} details"
                                        >
                                            View
                                        </a>

                                        @can('update', $project)
                                            <a
                                                href="{{ route('projects.edit', $project) }}"
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white"
                                                aria-label="Edit {{ $project->name }}"
                                            >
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
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                    aria-label="Delete {{ $project->name }}"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="space-y-3 md:hidden">
                @foreach ($projects as $project)
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    class="block truncate text-base font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                >
                                    {{ $project->name }}
                                </a>
                                <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    {{ $project->code }}
                                </span>
                            </div>
                            <x-status-badge :status="$project->status" />
                        </div>

                        @if ($project->description)
                            <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $project->description }}</p>
                        @endif

                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Administrator</dt>
                                <dd class="truncate font-medium text-slate-700 dark:text-slate-300">{{ $project->owner?->name ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Ownership</dt>
                                <dd>
                                    @if ($project->owner && method_exists($project->owner, 'trashed') && $project->owner->trashed())
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">Deactivated</span>
                                    @else
                                        <x-projects.ownership-badge :state="$project->owner ? $project->owner_assignment_type : 'none'" />
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <a
                                href="{{ route('projects.show', $project) }}"
                                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                View
                            </a>

                            @can('update', $project)
                                <a
                                    href="{{ route('projects.edit', $project) }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Edit
                                </a>
                            @endcan

                            @can('delete', $project)
                                <form
                                    method="POST"
                                    action="{{ route('projects.destroy', $project) }}"
                                    class="flex flex-1"
                                    data-confirm-delete
                                    data-confirm-title="Delete {{ $project->name }}?"
                                    data-confirm-text="This permanently removes the project. Deletion is blocked while it holds suites, cases, runs, or defects."
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-2 text-sm font-semibold text-rose-600 shadow-sm transition-colors hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                    >
                                        Delete
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($projects->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$projects" label="projects" />
                </div>
            @endif
        @endif
    </div>
@endsection
