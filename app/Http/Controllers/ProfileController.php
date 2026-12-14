<?php

namespace App\Http\Controllers;

use App\Actions\CancelEmailChangeAction;
use App\Actions\ChangeOwnPasswordAction;
use App\Actions\RequestEmailChangeAction;
use App\Actions\UpdateUserProfileAction;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserNotificationPreference;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signed-in user's own profile (§3.1, §9.4, §9.6).
 *
 * Profile and email changes are self-service: profile fields are edited
 * directly, while the current email address stays active until a new one is
 * verified through an emailed single-use link. Either the pending request or
 * the whole change can be cancelled with the current password. Password
 * changes are self-service too, confirmed with the current password.
 * Credential and identity rules live in the actions; this controller
 * validates the request shape and renders the state.
 */
class ProfileController extends Controller
{
    /**
     * Maximum profile picture size in kilobytes.
     */
    public const AVATAR_MAX_KILOBYTES = 20480;

    public function __construct(
        private readonly RequestEmailChangeAction $requestEmailChangeAction,
        private readonly CancelEmailChangeAction $cancelEmailChangeAction,
        private readonly UpdateUserProfileAction $updateUserProfileAction,
        private readonly ChangeOwnPasswordAction $changeOwnPasswordAction,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.index', [
            'user' => $user,
            'pendingEmailChange' => UserEmailAddress::query()
                ->where('user_id', $user->getKey())
                ->where('status', UserEmailAddress::STATUS_PENDING)
                ->first(),
            // §14.3: optional categories default to enabled until the user
            // saves a preference; security notifications are mandatory.
            'notificationPreferences' => $user->notificationPreference,
            // §15.6: the account holder's own recent deliveries. Only the
            // user-safe fields are rendered; internal diagnostics stay out.
            'notificationDeliveries' => NotificationDelivery::query()
                ->where('user_id', $user->getKey())
                ->with('retries')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Update the signed-in user's own profile fields (§3.1, §6.5).
     *
     * Accepts the existing account fields plus Section I (Personal
     * Information) of CS Form No. 212, Revised 2026. Email, password, role,
     * and account status keep their separate workflows, so any extra
     * submitted input is ignored.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],

            'surname' => ['nullable', 'string', 'max:100'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'name_extension' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'sex_at_birth' => ['nullable', Rule::in(['male', 'female'])],
            'civil_status' => ['nullable', Rule::in(['single', 'married', 'widowed', 'separated', 'solo_parent', 'other'])],
            'civil_status_other' => ['nullable', 'string', 'max:100'],
            'height_m' => ['nullable', 'numeric', 'between:0,3'],
            'weight_kg' => ['nullable', 'numeric', 'between:0,999.99'],
            'blood_type' => ['nullable', 'string', 'max:5'],
            'umid_id' => ['nullable', 'string', 'max:50'],
            'pagibig_id' => ['nullable', 'string', 'max:50'],
            'philhealth_no' => ['nullable', 'string', 'max:50'],
            'phil_sys_no' => ['nullable', 'string', 'max:50'],
            'tin_no' => ['nullable', 'string', 'max:50'],
            'agency_employee_no' => ['nullable', 'string', 'max:50'],
            'citizenship' => ['nullable', Rule::in(['filipino', 'dual'])],
            'citizenship_basis' => ['nullable', Rule::in(['by_birth', 'by_naturalization'])],
            'citizenship_country' => ['nullable', 'string', 'max:100'],
            'residential_house_no' => ['nullable', 'string', 'max:100'],
            'residential_street' => ['nullable', 'string', 'max:100'],
            'residential_subdivision' => ['nullable', 'string', 'max:100'],
            'residential_barangay' => ['nullable', 'string', 'max:100'],
            'residential_city' => ['nullable', 'string', 'max:100'],
            'residential_province' => ['nullable', 'string', 'max:100'],
            'residential_zip' => ['nullable', 'string', 'max:10'],
            'permanent_same_as_residential' => ['nullable', Rule::in(['Y'])],
            'permanent_house_no' => ['nullable', 'string', 'max:100'],
            'permanent_street' => ['nullable', 'string', 'max:100'],
            'permanent_subdivision' => ['nullable', 'string', 'max:100'],
            'permanent_barangay' => ['nullable', 'string', 'max:100'],
            'permanent_city' => ['nullable', 'string', 'max:100'],
            'permanent_province' => ['nullable', 'string', 'max:100'],
            'permanent_zip' => ['nullable', 'string', 'max:10'],
            'telephone_no' => ['nullable', 'string', 'max:30'],
        ]);

        $user = $request->user();

        $this->updateUserProfileAction->execute($user, $user, $validated);

        return redirect()
            ->route('profile')
            ->with('status', 'Your profile was updated.');
    }

    /**
     * Replace the signed-in user's profile picture.
     *
     * The upload lives on the private disk and is streamed back through
     * the avatar route, so deployments need no public storage symlink.
     * Replacing a picture deletes the previous file.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::AVATAR_MAX_KILOBYTES],
        ]);

        $user = $request->user();
        $previousPath = $user->avatar_path;

        $path = $validated['avatar']->store('avatars/'.$user->getKey(), 'local');

        $user->forceFill(['avatar_path' => $path])->save();

        if ($previousPath !== null && $previousPath !== $path) {
            Storage::disk('local')->delete($previousPath);
        }

        return redirect()
            ->route('profile')
            ->with('status', 'Your profile picture was updated.');
    }

    /**
     * Stream an account's uploaded picture; the UI falls back to initials
     * when the account has none or the file is missing.
     */
    public function avatar(User $user): StreamedResponse
    {
        $path = $user->avatar_path;

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Change the signed-in user's own password (§6.5, §11.4).
     *
     * The current password must be confirmed and the new password must
     * satisfy the approved policy. The current session stays signed in,
     * every other database session is ended, and existing OAuth tokens are
     * left untouched.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'max:64',
                'confirmed',
                new PasswordPolicy,
            ],
        ]);

        $this->changeOwnPasswordAction->execute(
            $request->user(),
            $validated['current_password'],
            $validated['password'],
            $request->session()->getId(),
        );

        return redirect()
            ->route('profile')
            ->with('status', 'Your password was changed. Your other signed-in sessions have been ended.');
    }

    /**
     * Update the signed-in user's optional notification categories (§14.3).
     *
     * Security and account activity notifications are mandatory and are not
     * configurable here. An unchecked optional category is stored as
     * disabled; the preference is created on first save.
     */
    public function updateNotificationPreferences(Request $request): RedirectResponse
    {
        $request->validate([
            'project_activity_enabled' => ['nullable', 'boolean'],
            'system_announcements_enabled' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        UserNotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'project_activity_enabled' => $request->boolean('project_activity_enabled'),
                'system_announcements_enabled' => $request->boolean('system_announcements_enabled'),
            ],
        );

        return redirect()
            ->route('profile')
            ->with('status', 'Your notification preferences were updated.');
    }

    /**
     * Start or replace a self-service email change.
     */
    public function requestEmailChange(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => ['required', 'string'],
        ]);

        $this->requestEmailChangeAction->execute(
            $request->user(),
            $validated['current_password'],
            $validated['email'],
            $request->ip(),
        );

        return redirect()
            ->route('profile')
            ->with('status', 'A verification link was sent to your new address. Your current email stays active until you confirm it.');
    }

    /**
     * Cancel the signed-in user's own pending email change.
     */
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $this->cancelEmailChangeAction->execute(
            $request->user(),
            $request->user(),
            $validated['current_password'],
        );

        return redirect()
            ->route('profile')
            ->with('status', 'Your pending email change was cancelled. Your current email remains unchanged.');
    }
}
