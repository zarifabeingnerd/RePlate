<?php

namespace App\Services;

use App\Enums\OrganizationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\RiderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a participant account with its role profile and (if applicable)
 * organization. New accounts start as "pending" until an admin verifies
 * them.
 */
class RegistrationService
{
    public const DONOR_TYPES = ['restaurant', 'grocery', 'caterer', 'household'];

    public const RECIPIENT_TYPES = ['individual', 'ngo', 'shelter'];

    /** Organization types that require an organization record. */
    public const ORG_TYPES = ['restaurant', 'grocery', 'caterer', 'ngo', 'shelter'];

    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $role = UserRole::from($data['role']);

            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);
            $user->role = $role;
            $user->status = UserStatus::Pending;
            $user->save();

            $orgType = $data['org_type'] ?? null;
            $organization = null;
            if ($orgType && in_array($orgType, self::ORG_TYPES, true)) {
                $organization = $user->organization()->create([
                    'name' => $data['organization_name'],
                    'type' => $orgType,
                    'registration_number' => $data['registration_number'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                ]);
            }

            match ($role) {
                UserRole::Donor => $user->donorProfile()->create([
                    'organization_id' => $organization?->id,
                    'donor_type' => $orgType ?? OrganizationType::Household->value,
                ]),
                UserRole::Recipient => $user->recipientProfile()->create([
                    'organization_id' => $organization?->id,
                    'recipient_type' => $orgType ?? OrganizationType::Individual->value,
                    'daily_capacity' => (int) ($data['daily_capacity'] ?? 10),
                    'people_served' => (int) ($data['people_served'] ?? 1),
                    'can_self_pickup' => (bool) ($data['can_self_pickup'] ?? true),
                ]),
                UserRole::Rider => $user->riderProfile()->create([
                    'vehicle_type' => $data['vehicle_type'] ?? 'bicycle',
                    'service_radius_km' => (int) ($data['service_radius_km'] ?? 10),
                ]),
                UserRole::Admin => null,
            };

            return $user;
        });
    }

    /** Validation rules shared by web registration (and future API). */
    public static function rules(): array
    {
        $orgRequired = 'required_if:org_type,'.implode(',', self::ORG_TYPES);

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:donor,recipient,rider'],
            'org_type' => [
                'nullable',
                'required_if:role,donor', 'required_if:role,recipient',
                'in:'.implode(',', array_merge(self::DONOR_TYPES, self::RECIPIENT_TYPES)),
            ],
            'organization_name' => ['nullable', $orgRequired, 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'daily_capacity' => ['nullable', 'required_if:role,recipient', 'integer', 'min:1', 'max:5000'],
            'people_served' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'can_self_pickup' => ['nullable', 'boolean'],
            'vehicle_type' => ['nullable', 'required_if:role,rider', 'in:'.implode(',', array_keys(RiderProfile::VEHICLES))],
            'service_radius_km' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /** Donor org types must match the donor role (and vice versa). */
    public static function typeMatchesRole(?string $role, ?string $type): bool
    {
        return match ($role) {
            'donor' => in_array($type, self::DONOR_TYPES, true),
            'recipient' => in_array($type, self::RECIPIENT_TYPES, true),
            default => true,
        };
    }
}
