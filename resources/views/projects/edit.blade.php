@extends('layouts.app')

@section('title', 'Edit '.$project->name.' | TestOps')

@section('content')
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500 dark:text-slate-400">
            <ol class="flex items-center gap-1.5">
                <li>
                    <a
                        href="{{ route('projects.show', $project) }}"
                        class="-ml-2.5 inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2.5 transition-colors hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                        </svg>
                        {{ $project->name }}
                    </a>
                </li>
                <li aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</li>
                <li aria-current="page" class="text-slate-700 dark:text-slate-300">Edit project</li>
            </ol>
        </nav>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('projects._form', [
            'project' => $project,
            'action' => route('projects.update', $project),
            'submitLabel' => 'Save changes',
            'cancelUrl' => route('projects.show', $project),
            'heading' => 'Edit project',
            'description' => 'Update the project’s name, code, or description. Ownership and membership are managed from the project page.',
        ])
    </div>
@endsection
