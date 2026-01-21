<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class RegisterOfficialController extends Controller
{
    public function store(Request $request)
    {
        // Validation: adjust rules as needed.
        $data = $request->validate([
            'last_name' => ['required','string','max:255'],
            'first_name' => ['required','string','max:255'],
            'middle_name' => ['nullable','string','max:255'],
            'suffix' => ['nullable','string','max:50'],

            // contact numbers: expect 10 digits (without leading 0). Unique on user_credentials.contact_number
            'contact_number' => ['required','digits:10', Rule::unique('user_credentials','contact_number')],
            'secondary_contact_number' => ['nullable','digits:10'],

            // address fields mapped to users table
            'house' => ['nullable','string','max:255'],
            'street' => ['nullable','string','max:255'],
            'house_number' => ['nullable','string','max:255'],
            'barangay_input' => ['nullable','string','max:255'],
            'barangay' => ['nullable','string','max:255'],
            'city' => ['nullable','string','max:255'],
            'province' => ['nullable','string','max:255'],

            'phase' => ['nullable','string'],
            'package' => ['nullable','string'],

            'password' => ['required','string','min:6'],
            'sex' => ['nullable','string','max:50'],
            'birthdate' => ['nullable','date'],
            'civil_status' => ['nullable','string','max:50'],
            'fk_role_id' => ['nullable','integer'],

            // additional personal fields
            'place_of_birth' => ['nullable','string','max:255'],
            'religion' => ['nullable','string','max:255'],
            'nationality' => ['nullable','string','max:255'],
            'occupation' => ['nullable','string','max:255'],

            // email belongs to user_credentials table in your schema
            'email' => ['nullable','email', Rule::unique('user_credentials','email')],

            // legacy combined address (optional)
            'address' => ['nullable','string'],
        ]);

        // DEFAULT SUFFIX: make empty string if not provided
        if (empty($data['suffix'])) {
            $data['suffix'] = '';
        }

        // Normalize phone numbers: store as digits only (remove non-digits and leading 0)
        if (!empty($data['contact_number'])) {
            $contact = preg_replace('/\D+/', '', $data['contact_number']);
            if (Str::startsWith($contact, '0')) {
                $contact = ltrim($contact, '0'); // remove leading 0 if present
            }
            $data['contact_number'] = $contact;
        }

        if (!empty($data['secondary_contact_number'])) {
            $secondary = preg_replace('/\D+/', '', $data['secondary_contact_number']);
            if (Str::startsWith($secondary, '0')) {
                $secondary = ltrim($secondary, '0');
            }
            $data['secondary_contact_number'] = $secondary;
        }

        // Trim whitespace for optional fields
        if (!empty($data['phase'])) {
            $data['phase'] = trim($data['phase']);
        }
        if (!empty($data['package'])) {
            $data['package'] = trim($data['package']);
        }

        // Hash password (we will store hashed password in user_credentials.password)
        $hashedPassword = Hash::make($data['password']);

        // Prepare user payload (match users table column names as in User.php fillable)
        $userPayload = [
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'suffix' => $data['suffix'] ?? '',
            // prefer explicit house_number if provided (frontend sets this before post)
            'house_number' => $data['house_number'] ?? ($data['house'] ?? null),
            'street' => $data['street'] ?? null,
            'phase' => $data['phase'] ?? null,
            'package' => $data['package'] ?? null,
            'barangay' => $data['barangay'] ?? ($data['barangay_input'] ?? null),
            'city' => $data['city'] ?? null,
            'province' => $data['province'] ?? null,
            'sex' => $data['sex'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
            'place_of_birth' => $data['place_of_birth'] ?? null,
            'religion' => $data['religion'] ?? null,
            'nationality' => $data['nationality'] ?? null,
            'occupation' => $data['occupation'] ?? null,
            'civil_status' => $data['civil_status'] ?? null,
            'fk_role_id' => $data['fk_role_id'] ?? null,
            // 'profile_description' => null, // add if your form provides it
        ];

        DB::beginTransaction();

        try {
            // Create user (users table)
            $user = User::create($userPayload);

            // Create credential linked to the user (user_credentials table)
            $credentialPayload = [
                'fk_user_id' => $user->user_id,
                'contact_number' => $data['contact_number'],
                'secondary_contact_number' => $data['secondary_contact_number'] ?? null,
                'email' => $data['email'] ?? null,
                'password' => $hashedPassword,
            ];

            UserCredential::create($credentialPayload);

            DB::commit();

            // Redirect with success message (same route as before)
            return redirect()->route('login_admin')
                             ->with('success', 'Registration successful. You may now log in.');

        } catch (\Throwable $e) {
            DB::rollBack();

            // In production you should log $e->getMessage()
            return back()->withInput()
                         ->withErrors(['error' => 'Registration failed. Please try again.']);
        }
    }
}
