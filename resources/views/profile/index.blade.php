@extends('layouts.app')

@section('title', 'Profile | TestOps')

@php
    $cardClass = 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    $cardHeaderClass = 'flex items-start gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:px-6';
    $cardBodyClass = 'px-5 py-5 sm:px-6';
    $cardFooterClass = 'flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-slate-50/60 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/40 sm:px-6';
    $iconTileClass = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400';
    $labelClass = 'block text-xs font-medium text-slate-500 dark:text-slate-400';
    $inputClass = 'mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500';
    $primaryButtonClass = 'inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900';
    $chipClass = 'inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300';
    $avatarUrl = $user->avatarUrl();
    $avatarMaxMegabytes = intdiv(\App\Http\Controllers\ProfileController::AVATAR_MAX_KILOBYTES, 1024);
    $initials = \Illuminate\Support\Str::of($user->name ?: $user->email)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part): string => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
        ->implode('') ?: '?';
@endphp

@section('content')
    <section aria-labelledby="profile-heading" class="mx-auto max-w-5xl space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600 dark:text-indigo-400">
                Account settings
            </p>
            <h1 id="profile-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                Profile
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                @if ($user->name)
                    Signed in as <span class="font-medium text-slate-700 dark:text-slate-300">{{ $user->name }}</span>.
                @else
                    You are signed in.
                @endif
                Manage your personal details, sign-in credentials, and notification preferences here.
            </p>
        </header>

        {{-- Identity summary: read-only snapshot of the account this page belongs to. --}}
        <div class="relative rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="pointer-events-none absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500/10 via-transparent to-transparent dark:from-indigo-500/15" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex min-w-0 items-center gap-4">
                    <details id="avatar-menu" class="relative shrink-0">
                        <summary
                            class="group relative flex h-14 w-14 cursor-pointer list-none items-center justify-center rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 [&::-webkit-details-marker]:hidden"
                            aria-label="Profile picture options"
                            title="Change or view profile picture"
                        >
                            @if ($avatarUrl)
                                <img
                                    src="{{ $avatarUrl }}"
                                    alt="{{ $user->name ?: 'Profile picture' }}"
                                    class="h-14 w-14 rounded-2xl object-cover shadow-sm ring-1 ring-slate-200 transition-opacity group-hover:opacity-90 dark:ring-slate-700"
                                >
                            @else
                                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-semibold tracking-wide text-white shadow-sm">
                                    {{ $initials }}
                                </span>
                            @endif
                            <span class="pointer-events-none absolute -right-1 -bottom-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-slate-900 text-white shadow-sm dark:border-slate-900">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 8.5A2.5 2.5 0 0 1 5.5 6h1.382a1.5 1.5 0 0 0 1.06-.44l.828-.828A1.5 1.5 0 0 1 9.83 4.3h4.34a1.5 1.5 0 0 1 1.06.44l.828.828a1.5 1.5 0 0 0 1.06.44h1.382A2.5 2.5 0 0 1 21 8.5v9A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5z" />
                                    <circle cx="12" cy="13" r="3.25" />
                                </svg>
                            </span>
                        </summary>

                        <div class="absolute left-0 z-40 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg shadow-slate-900/10 dark:border-slate-700 dark:bg-slate-900 dark:shadow-black/30">
                            @if ($avatarUrl)
                                <button
                                    type="button"
                                    onclick="document.getElementById('avatar-menu').open = false; document.getElementById('avatar-preview').showModal(); document.getElementById('avatar-preview').focus();"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 focus:bg-slate-100 focus:outline-none dark:text-slate-200 dark:hover:bg-slate-800 dark:focus:bg-slate-800"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    See profile picture
                                </button>
                            @endif
                            <button
                                type="button"
                                onclick="document.getElementById('avatar-menu').open = false; document.getElementById('avatar-file').click();"
                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 focus:bg-slate-100 focus:outline-none dark:text-slate-200 dark:hover:bg-slate-800 dark:focus:bg-slate-800"
                            >
                                <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5zm10.5-11.25h.008v.008h-.008V8.25z" />
                                </svg>
                                Choose profile picture
                            </button>
                        </div>
                    </details>

                    <form id="avatar-upload-form" method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="hidden">
                        @csrf
                        <label for="avatar-file" class="sr-only">Choose a profile picture (JPG, PNG, or WebP up to {{ $avatarMaxMegabytes }} MB)</label>
                        <input
                            id="avatar-file"
                            type="file"
                            name="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            onchange="this.form.submit()"
                        >
                    </form>

                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold text-slate-900 dark:text-slate-100">
                            {{ $user->name ?: 'Unnamed account' }}
                        </p>
                        <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                        @if ($user->job_title || $user->department)
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                @if ($user->job_title)
                                    <span class="{{ $chipClass }}">{{ $user->job_title }}</span>
                                @endif
                                @if ($user->department)
                                    <span class="{{ $chipClass }}">{{ $user->department }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 sm:justify-end">
                    @if ($user->contact_number)
                        <span class="{{ $chipClass }}">{{ $user->contact_number }}</span>
                    @endif
                    @if ($user->email_verified_at)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            Verified
                        </span>
                    @endif
                    @if ($user->created_at)
                        <span class="{{ $chipClass }}">
                            Member since <x-local-time :at="$user->created_at" format="M Y" />
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Avatar actions live in the identity summary menu; errors surface here. --}}
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-2">
            {{-- Personal details (§3.1, §6.5): display name, job title, department. --}}
            <div class="{{ $cardClass }} lg:col-span-2">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Personal details</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            These details identify you across the application. Your email address, password, and
                            system role are managed separately.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }} grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="profile-name" class="{{ $labelClass }}">Display name</label>
                            <input
                                id="profile-name"
                                type="text"
                                name="name"
                                maxlength="255"
                                autocomplete="name"
                                value="{{ old('name', $user->name) }}"
                                class="{{ $inputClass }}"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="profile-job-title" class="{{ $labelClass }}">Job title</label>
                            <input
                                id="profile-job-title"
                                type="text"
                                name="job_title"
                                maxlength="100"
                                value="{{ old('job_title', $user->job_title) }}"
                                class="{{ $inputClass }}"
                            >
                            @error('job_title')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="profile-department" class="{{ $labelClass }}">Department</label>
                            <input
                                id="profile-department"
                                type="text"
                                name="department"
                                maxlength="100"
                                value="{{ old('department', $user->department) }}"
                                class="{{ $inputClass }}"
                            >
                            @error('department')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <p class="mr-auto hidden text-xs text-slate-400 dark:text-slate-500 sm:block">
                            Changes are recorded in the audit log.
                        </p>
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Save details
                        </button>
                    </div>
                </form>
            </div>

            {{-- PDS Section I (Personal Information), CS Form No. 212 Revised 2026. --}}
            <div class="{{ $cardClass }} lg:col-span-2">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                            <path d="M10 17 5 12l5-5" />
                            <path d="M15 12H5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">PDS personal information</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Section I of CS Form No. 212, Revised 2026. Mobile number and e-mail come from your
                            account.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }} space-y-6">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label for="pds-surname" class="{{ $labelClass }}">Surname</label>
                                    <input id="pds-surname" type="text" name="surname" maxlength="100" autocomplete="family-name" value="{{ old('surname', $user->surname) }}" class="{{ $inputClass }}">
                                    @error('surname')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-first-name" class="{{ $labelClass }}">First name</label>
                                    <input id="pds-first-name" type="text" name="first_name" maxlength="100" autocomplete="given-name" value="{{ old('first_name', $user->first_name) }}" class="{{ $inputClass }}">
                                    @error('first_name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-middle-name" class="{{ $labelClass }}">Middle name</label>
                                    <input id="pds-middle-name" type="text" name="middle_name" maxlength="100" autocomplete="additional-name" value="{{ old('middle_name', $user->middle_name) }}" class="{{ $inputClass }}">
                                    @error('middle_name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-name-extension" class="{{ $labelClass }}">Name extension (Jr., Sr.)</label>
                                    <input id="pds-name-extension" type="text" name="name_extension" maxlength="20" autocomplete="honorific-suffix" value="{{ old('name_extension', $user->name_extension) }}" class="{{ $inputClass }}">
                                    @error('name_extension')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Birth and civil status</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <label for="pds-date-of-birth" class="{{ $labelClass }}">Date of birth</label>
                                    <input
                                        id="pds-date-of-birth"
                                        type="text"
                                        name="date_of_birth"
                                        value="{{ old('date_of_birth', $user->date_of_birth) }}"
                                        placeholder="dd/mm/yyyy"
                                        autocomplete="off"
                                        data-flatpickr
                                        data-flatpickr-min="1900-01-01"
                                        data-flatpickr-max="today"
                                        class="{{ $inputClass }}"
                                    >
                                    @error('date_of_birth')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-place-of-birth" class="{{ $labelClass }}">Place of birth</label>
                                    <input id="pds-place-of-birth" type="text" name="place_of_birth" maxlength="255" value="{{ old('place_of_birth', $user->place_of_birth) }}" class="{{ $inputClass }}">
                                    @error('place_of_birth')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-sex-at-birth" class="{{ $labelClass }}">Sex at birth</label>
                                    <select id="pds-sex-at-birth" name="sex_at_birth" class="{{ $inputClass }} cursor-pointer">
                                        <option value="">Select</option>
                                        <option value="male" @selected(old('sex_at_birth', $user->sex_at_birth) === 'male')>Male</option>
                                        <option value="female" @selected(old('sex_at_birth', $user->sex_at_birth) === 'female')>Female</option>
                                    </select>
                                    @error('sex_at_birth')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-civil-status" class="{{ $labelClass }}">Civil status</label>
                                    <select id="pds-civil-status" name="civil_status" class="{{ $inputClass }} cursor-pointer">
                                        <option value="">Select</option>
                                        <option value="single" @selected(old('civil_status', $user->civil_status) === 'single')>Single</option>
                                        <option value="married" @selected(old('civil_status', $user->civil_status) === 'married')>Married</option>
                                        <option value="widowed" @selected(old('civil_status', $user->civil_status) === 'widowed')>Widow/er</option>
                                        <option value="separated" @selected(old('civil_status', $user->civil_status) === 'separated')>Separated</option>
                                        <option value="solo_parent" @selected(old('civil_status', $user->civil_status) === 'solo_parent')>Solo parent</option>
                                        <option value="other" @selected(old('civil_status', $user->civil_status) === 'other')>Others</option>
                                    </select>
                                    @error('civil_status')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-civil-status-other" class="{{ $labelClass }}">If others, specify</label>
                                    <input id="pds-civil-status-other" type="text" name="civil_status_other" maxlength="100" value="{{ old('civil_status_other', $user->civil_status_other) }}" class="{{ $inputClass }}">
                                    @error('civil_status_other')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Physical details</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="pds-height" class="{{ $labelClass }}">Height (m)</label>
                                    <input id="pds-height" type="number" name="height_m" step="0.01" min="0" max="3" value="{{ old('height_m', $user->height_m) }}" class="{{ $inputClass }}">
                                    @error('height_m')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-weight" class="{{ $labelClass }}">Weight (kg)</label>
                                    <input id="pds-weight" type="number" name="weight_kg" step="0.01" min="0" max="999.99" value="{{ old('weight_kg', $user->weight_kg) }}" class="{{ $inputClass }}">
                                    @error('weight_kg')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-blood-type" class="{{ $labelClass }}">Blood type</label>
                                    <input id="pds-blood-type" type="text" name="blood_type" maxlength="5" value="{{ old('blood_type', $user->blood_type) }}" class="{{ $inputClass }}">
                                    @error('blood_type')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Government IDs</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <label for="pds-umid" class="{{ $labelClass }}">UMID ID no.</label>
                                    <input id="pds-umid" type="text" name="umid_id" maxlength="50" value="{{ old('umid_id', $user->umid_id) }}" class="{{ $inputClass }}">
                                    @error('umid_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-pagibig" class="{{ $labelClass }}">PAG-IBIG ID no.</label>
                                    <input id="pds-pagibig" type="text" name="pagibig_id" maxlength="50" value="{{ old('pagibig_id', $user->pagibig_id) }}" class="{{ $inputClass }}">
                                    @error('pagibig_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-philhealth" class="{{ $labelClass }}">PhilHealth no.</label>
                                    <input id="pds-philhealth" type="text" name="philhealth_no" maxlength="50" value="{{ old('philhealth_no', $user->philhealth_no) }}" class="{{ $inputClass }}">
                                    @error('philhealth_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-philsys" class="{{ $labelClass }}">PhilSys card number</label>
                                    <input id="pds-philsys" type="text" name="phil_sys_no" maxlength="50" value="{{ old('phil_sys_no', $user->phil_sys_no) }}" class="{{ $inputClass }}">
                                    @error('phil_sys_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-tin" class="{{ $labelClass }}">TIN no.</label>
                                    <input id="pds-tin" type="text" name="tin_no" maxlength="50" value="{{ old('tin_no', $user->tin_no) }}" class="{{ $inputClass }}">
                                    @error('tin_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-agency-employee" class="{{ $labelClass }}">Agency employee no.</label>
                                    <input id="pds-agency-employee" type="text" name="agency_employee_no" maxlength="50" value="{{ old('agency_employee_no', $user->agency_employee_no) }}" class="{{ $inputClass }}">
                                    @error('agency_employee_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Citizenship</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="pds-citizenship" class="{{ $labelClass }}">Citizenship</label>
                                    <select id="pds-citizenship" name="citizenship" class="{{ $inputClass }} cursor-pointer">
                                        <option value="">Select</option>
                                        <option value="filipino" @selected(old('citizenship', $user->citizenship) === 'filipino')>Filipino</option>
                                        <option value="dual" @selected(old('citizenship', $user->citizenship) === 'dual')>Dual citizenship</option>
                                    </select>
                                    @error('citizenship')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-citizenship-basis" class="{{ $labelClass }}">Dual citizenship basis</label>
                                    <select id="pds-citizenship-basis" name="citizenship_basis" class="{{ $inputClass }} cursor-pointer">
                                        <option value="">Select</option>
                                        <option value="by_birth" @selected(old('citizenship_basis', $user->citizenship_basis) === 'by_birth')>By birth</option>
                                        <option value="by_naturalization" @selected(old('citizenship_basis', $user->citizenship_basis) === 'by_naturalization')>By naturalization</option>
                                    </select>
                                    @error('citizenship_basis')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-citizenship-country" class="{{ $labelClass }}">Country</label>
                                    <input id="pds-citizenship-country" type="text" name="citizenship_country" maxlength="100" value="{{ old('citizenship_country', $user->citizenship_country) }}" class="{{ $inputClass }}">
                                    @error('citizenship_country')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Residential address</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label for="pds-residential-house" class="{{ $labelClass }}">House/Block/Lot no.</label>
                                    <input id="pds-residential-house" type="text" name="residential_house_no" maxlength="100" value="{{ old('residential_house_no', $user->residential_house_no) }}" class="{{ $inputClass }}">
                                    @error('residential_house_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-street" class="{{ $labelClass }}">Street</label>
                                    <input id="pds-residential-street" type="text" name="residential_street" maxlength="100" value="{{ old('residential_street', $user->residential_street) }}" class="{{ $inputClass }}">
                                    @error('residential_street')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-subdivision" class="{{ $labelClass }}">Subdivision/Village</label>
                                    <input id="pds-residential-subdivision" type="text" name="residential_subdivision" maxlength="100" value="{{ old('residential_subdivision', $user->residential_subdivision) }}" class="{{ $inputClass }}">
                                    @error('residential_subdivision')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-barangay" class="{{ $labelClass }}">Barangay</label>
                                    <input id="pds-residential-barangay" type="text" name="residential_barangay" maxlength="100" value="{{ old('residential_barangay', $user->residential_barangay) }}" class="{{ $inputClass }}">
                                    @error('residential_barangay')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-city" class="{{ $labelClass }}">City/Municipality</label>
                                    <input id="pds-residential-city" type="text" name="residential_city" maxlength="100" value="{{ old('residential_city', $user->residential_city) }}" class="{{ $inputClass }}">
                                    @error('residential_city')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-province" class="{{ $labelClass }}">Province</label>
                                    <input id="pds-residential-province" type="text" name="residential_province" maxlength="100" value="{{ old('residential_province', $user->residential_province) }}" class="{{ $inputClass }}">
                                    @error('residential_province')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-residential-zip" class="{{ $labelClass }}">ZIP code</label>
                                    <input id="pds-residential-zip" type="text" name="residential_zip" maxlength="10" value="{{ old('residential_zip', $user->residential_zip) }}" class="{{ $inputClass }}">
                                    @error('residential_zip')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Permanent address</h3>
                                <label for="pds-permanent-same" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
                                    <input
                                        id="pds-permanent-same"
                                        type="checkbox"
                                        name="permanent_same_as_residential"
                                        value="Y"
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                        @checked(old('permanent_same_as_residential', $user->permanent_same_as_residential) === 'Y')
                                    >
                                    Same as residential address
                                </label>
                            </div>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label for="pds-permanent-house" class="{{ $labelClass }}">House/Block/Lot no.</label>
                                    <input id="pds-permanent-house" type="text" name="permanent_house_no" maxlength="100" value="{{ old('permanent_house_no', $user->permanent_house_no) }}" class="{{ $inputClass }}">
                                    @error('permanent_house_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-street" class="{{ $labelClass }}">Street</label>
                                    <input id="pds-permanent-street" type="text" name="permanent_street" maxlength="100" value="{{ old('permanent_street', $user->permanent_street) }}" class="{{ $inputClass }}">
                                    @error('permanent_street')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-subdivision" class="{{ $labelClass }}">Subdivision/Village</label>
                                    <input id="pds-permanent-subdivision" type="text" name="permanent_subdivision" maxlength="100" value="{{ old('permanent_subdivision', $user->permanent_subdivision) }}" class="{{ $inputClass }}">
                                    @error('permanent_subdivision')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-barangay" class="{{ $labelClass }}">Barangay</label>
                                    <input id="pds-permanent-barangay" type="text" name="permanent_barangay" maxlength="100" value="{{ old('permanent_barangay', $user->permanent_barangay) }}" class="{{ $inputClass }}">
                                    @error('permanent_barangay')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-city" class="{{ $labelClass }}">City/Municipality</label>
                                    <input id="pds-permanent-city" type="text" name="permanent_city" maxlength="100" value="{{ old('permanent_city', $user->permanent_city) }}" class="{{ $inputClass }}">
                                    @error('permanent_city')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-province" class="{{ $labelClass }}">Province</label>
                                    <input id="pds-permanent-province" type="text" name="permanent_province" maxlength="100" value="{{ old('permanent_province', $user->permanent_province) }}" class="{{ $inputClass }}">
                                    @error('permanent_province')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pds-permanent-zip" class="{{ $labelClass }}">ZIP code</label>
                                    <input id="pds-permanent-zip" type="text" name="permanent_zip" maxlength="10" value="{{ old('permanent_zip', $user->permanent_zip) }}" class="{{ $inputClass }}">
                                    @error('permanent_zip')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Contact</h3>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="profile-contact-number" class="{{ $labelClass }}">Mobile no.</label>
                                    <input
                                        id="profile-contact-number"
                                        type="text"
                                        name="contact_number"
                                        maxlength="30"
                                        autocomplete="tel"
                                        value="{{ old('contact_number', $user->contact_number) }}"
                                        class="{{ $inputClass }}"
                                    >
                                    @error('contact_number')
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="pds-telephone" class="{{ $labelClass }}">Telephone no.</label>
                                    <input id="pds-telephone" type="text" name="telephone_no" maxlength="30" value="{{ old('telephone_no', $user->telephone_no) }}" class="{{ $inputClass }}">
                                    @error('telephone_no')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <p class="{{ $labelClass }}">E-mail address</p>
                                    <p class="mt-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                        {{ $user->email }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                                        Change it in the Email address card below.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <p class="mr-auto hidden text-xs text-slate-400 dark:text-slate-500 sm:block">
                            Changes are recorded in the audit log.
                        </p>
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Save PDS information
                        </button>
                    </div>
                </form>
            </div>

            {{-- Email address (§9.6): current address stays active until the new one is verified. --}}
            <div class="{{ $cardClass }}">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2.5" y="4.5" width="19" height="15" rx="2.5" />
                            <path d="m3 6 9 6.5L21 6" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Email address</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Changing it sends a single-use verification link. The current address stays active
                            until you confirm the new one.
                        </p>
                    </div>
                </div>

                <div class="{{ $cardBodyClass }} space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Current email
                            </p>
                            <p class="mt-0.5 truncate text-sm font-medium text-slate-700 dark:text-slate-300">{{ $user->email }}</p>
                        </div>
                        @if ($user->email_verified_at)
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                Verified
                            </span>
                        @else
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                Unverified
                            </span>
                        @endif
                    </div>

                    @if ($pendingEmailChange !== null)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/70 dark:bg-amber-500/10">
                            <p class="text-sm text-amber-800 dark:text-amber-300">
                                A change to <span class="font-semibold">{{ $pendingEmailChange->email }}</span> is awaiting
                                verification. Your current address stays active until you confirm the new one.
                            </p>

                            <form method="POST" action="{{ route('profile.email.cancel') }}" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    <label for="cancel-current-password" class="block text-xs font-medium text-amber-800 dark:text-amber-300">
                                        Your current password <span class="text-red-500" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="cancel-current-password"
                                        type="password"
                                        name="current_password"
                                        required
                                        autocomplete="current-password"
                                        class="mt-1.5 block w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-amber-900/70 dark:bg-slate-950 dark:text-slate-100"
                                    >
                                </div>
                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:border-amber-900/70 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-950/40"
                                    >
                                        Cancel pending change
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('profile.email.update') }}">
                    @csrf

                    <div class="{{ $cardBodyClass }} space-y-4 border-t border-slate-200 dark:border-slate-800">
                        <div>
                            <label for="new-email" class="{{ $labelClass }}">
                                New email address <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="new-email"
                                type="email"
                                name="email"
                                required
                                maxlength="255"
                                autocomplete="email"
                                placeholder="you@example.com"
                                class="{{ $inputClass }}"
                            >
                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                We email a single-use verification link to this address. Your current email stays
                                active until you confirm the new one.
                            </p>
                        </div>
                        <div>
                            <label for="change-current-password" class="{{ $labelClass }}">
                                Your current password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="change-current-password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                class="{{ $inputClass }}"
                            >
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Send verification link
                        </button>
                    </div>
                </form>
            </div>

            {{-- Password (§11.4): self-service change; other sessions are ended. --}}
            <div class="{{ $cardClass }}">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="10.5" width="16" height="10" rx="2" />
                            <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Password</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Choose a new password. Your other signed-in sessions will be ended; this session stays
                            signed in.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }} space-y-4">
                        <div>
                            <label for="password-current-password" class="{{ $labelClass }}">
                                Current password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-current-password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                class="{{ $inputClass }}"
                            >
                            @error('current_password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password-new-password" class="{{ $labelClass }}">
                                New password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-new-password"
                                type="password"
                                name="password"
                                required
                                minlength="12"
                                maxlength="64"
                                autocomplete="new-password"
                                class="{{ $inputClass }}"
                            >
                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                At least 12 characters, including an uppercase letter, a lowercase letter, a number,
                                and a symbol.
                            </p>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password-confirmation" class="{{ $labelClass }}">
                                Confirm new password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="12"
                                maxlength="64"
                                autocomplete="new-password"
                                class="{{ $inputClass }}"
                            >
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Change password
                        </button>
                    </div>
                </form>
            </div>

            {{-- Notification preferences (§14.3): security mail is mandatory. --}}
            <div class="{{ $cardClass }} lg:col-span-2">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.7 21a2 2 0 0 1-3.4 0" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Email notifications</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Security and account activity emails are always sent. Choose which optional categories
                            you want to receive.
                        </p>
                    </div>
                </div>

                <div class="{{ $cardBodyClass }} space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Security and account activity</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Password resets, email verification, and account changes.
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Always on
                        </span>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.notifications.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }} grid gap-3 pt-0 sm:grid-cols-2">
                        <label for="notification-project-activity" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">Project activity</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                    Updates about projects you own or belong to.
                                </span>
                            </span>
                            <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                                <input
                                    id="notification-project-activity"
                                    type="checkbox"
                                    name="project_activity_enabled"
                                    value="1"
                                    @checked((bool) old('project_activity_enabled', $notificationPreferences?->project_activity_enabled ?? true))
                                    class="peer sr-only"
                                >
                                <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                            </span>
                        </label>

                        <label for="notification-system-announcements" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">System announcements</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                    Maintenance notices and release announcements.
                                </span>
                            </span>
                            <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                                <input
                                    id="notification-system-announcements"
                                    type="checkbox"
                                    name="system_announcements_enabled"
                                    value="1"
                                    @checked((bool) old('system_announcements_enabled', $notificationPreferences?->system_announcements_enabled ?? true))
                                    class="peer sr-only"
                                >
                                <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                            </span>
                        </label>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Save preferences
                        </button>
                    </div>
                </form>
            </div>

            {{-- §15.6: the account holder's own notification status. Only the
                 user-safe fields are shown — never internal transport errors and
                 no retry controls. --}}
            <div class="{{ $cardClass }} lg:col-span-2">
                <div class="{{ $cardHeaderClass }}">
                    <span class="{{ $iconTileClass }}">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 12h-4l-3 8-6-16-3 8H2" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Notification activity</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Recent emails sent to your account. Verification and password-reset emails can be
                            requested again through their normal workflows.
                        </p>
                    </div>
                </div>

                @if ($notificationDeliveries->isNotEmpty())
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($notificationDeliveries as $delivery)
                            @php
                                $status = $delivery->retries->last()?->status ?? $delivery->status;
                            @endphp
                            <li class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                                        {{ str_replace('_', ' ', ucfirst($delivery->notification_type)) }}
                                    </p>
                                    @if ($status === \App\Models\NotificationDelivery::STATUS_FAILED)
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $delivery->user_message ?: 'Your email could not be delivered. Please try again later.' }}
                                        </p>
                                    @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $delivery->suppressionReasonLabel() ?? 'Not sent.' }}.
                                        </p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    @if ($status === \App\Models\NotificationDelivery::STATUS_DELIVERED)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                    @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Suppressed</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400">Failed</span>
                                    @endif
                                    <time class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400" datetime="{{ $delivery->created_at?->toIso8601String() }}">
                                        <x-local-time :at="$delivery->created_at" fallback="—" />
                                    </time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        No notifications sent to your account yet.
                    </p>
                @endif
            </div>
        </div>

        @if ($avatarUrl)
            <dialog
                id="avatar-preview"
                class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/70 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                aria-labelledby="avatar-preview-title"
            >
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
                    <h2 id="avatar-preview-title" class="text-sm font-semibold">Profile picture</h2>
                    <form method="dialog">
                        <button class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Close
                        </button>
                    </form>
                </div>
                <div class="flex items-center justify-center bg-slate-50 p-4 dark:bg-slate-950">
                    <img
                        src="{{ $avatarUrl }}"
                        alt="{{ $user->name ?: 'Profile picture' }}"
                        class="max-h-[70vh] w-auto rounded-xl object-contain"
                    >
                </div>
            </dialog>
        @endif

        <script>
            (function () {
                var menu = document.getElementById('avatar-menu');
                var preview = document.getElementById('avatar-preview');

                if (menu) {
                    document.addEventListener('click', function (event) {
                        if (menu.open && !menu.contains(event.target)) {
                            menu.open = false;
                        }
                    });

                    document.addEventListener('keydown', function (event) {
                        if (event.key === 'Escape' && menu.open) {
                            menu.open = false;
                        }
                    });
                }

                if (preview) {
                    preview.addEventListener('click', function (event) {
                        if (event.target === preview) {
                            preview.close();
                        }
                    });
                }
            })();
        </script>

        <x-flatpickr />
    </section>
@endsection
