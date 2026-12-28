<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\FoodCategory;
use App\Models\RiderProfile;
use App\Services\RewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, RewardService $rewards): View
    {
        $user = $request->user()->load('organization', 'donorProfile', 'recipientProfile', 'riderProfile');

        return view('profile.edit', [
            'user' => $user,
            'categories' => FoodCategory::active()->get(),
            'badges' => $user->isAdmin() ? [] : $rewards->progress($user),
            'rating' => $user->averageRating(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->notify_sms = $request->boolean('notify_sms');
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profile updated.');
    }

    /** Organization and role-specific settings (capacity, vehicle…). */
    public function updateRoleProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($org = $user->organization) {
            $data = $request->validate([
                'organization_name' => ['required', 'string', 'max:255'],
                'registration_number' => ['nullable', 'string', 'max:64'],
                'description' => ['nullable', 'string', 'max:2000'],
            ]);
            $org->update([
                'name' => $data['organization_name'],
                'registration_number' => $data['registration_number'] ?? null,
                'description' => $data['description'] ?? null,
            ]);
        }

        if ($user->isRecipient()) {
            $data = $request->validate([
                'daily_capacity' => ['required', 'integer', 'min:1', 'max:5000'],
                'people_served' => ['required', 'integer', 'min:1', 'max:100000'],
                'preferred_category_ids' => ['nullable', 'array'],
                'preferred_category_ids.*' => ['integer', 'exists:food_categories,id'],
            ]);
            $user->recipientProfile->update([
                'daily_capacity' => $data['daily_capacity'],
                'people_served' => $data['people_served'],
                'can_self_pickup' => $request->boolean('can_self_pickup'),
                'preferred_category_ids' => array_map('intval', $data['preferred_category_ids'] ?? []),
            ]);
        }

        if ($user->isRider()) {
            $user->riderProfile->update($request->validate([
                'vehicle_type' => ['required', Rule::in(array_keys(RiderProfile::VEHICLES))],
                'service_radius_km' => ['required', 'integer', 'min:1', 'max:50'],
            ]));
        }

        return Redirect::route('profile.edit')->with('success', 'Settings saved.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', ['password' => ['required', 'current_password']]);

        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Administrator accounts cannot be self-deleted.');

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
