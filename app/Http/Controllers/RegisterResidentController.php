<?php

namespace App\Http\Controllers;

use App\Models\RegistrationReq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class RegisterResidentController extends Controller
{
    public function store(Request $request)
    {
        // Optional debug
        \Log::info('register resident attempt', ['ip' => $request->ip()]);

        // Validate incoming form. Keep optional personal fields nullable.
        $data = $request->validate([
            'last_name' => ['required','string','max:255'],
            'first_name' => ['required','string','max:255'],
            'middle_name' => ['nullable','string','max:255'],
            'suffix' => ['nullable','string','max:50'],

            // contact numbers: expect 10 digits (without +63 in UI). Unique on contact_number.
            'contact_number' => ['required','digits:10', Rule::unique('registration_requests','contact_number')],
            'secondary_contact_number' => ['nullable','digits:10'],

            'email' => ['nullable','email','max:255', Rule::unique('registration_requests','email')],

            'phase' => ['nullable','string','max:50'],
            'package' => ['nullable','string','max:50'],

            'password' => ['required','string','min:6'],
            'sex' => ['nullable','string','max:50'],
            'birthdate' => ['nullable','date'],
            'civil_status' => ['nullable','string','max:50'],
            'fk_role_id' => ['nullable','integer'],

            // address pieces
            'address' => ['nullable','string','max:1000'],
            'house_number' => ['nullable','string','max:255'],
            'street' => ['nullable','string','max:255'],
            'barangay' => ['nullable','string','max:255'],
            'city' => ['nullable','string','max:255'],
            'province' => ['nullable','string','max:255'],

            // additional personal info
            'place_of_birth' => ['nullable','string','max:255'],
            'religion' => ['nullable','string','max:255'],
            'nationality' => ['nullable','string','max:255'],
            'occupation' => ['nullable','string','max:255'],

            // proof file (image) - optional
            'proof' => ['nullable','image','max:10240'],
        ]);

        // -----------------------
        // Normalize phone numbers
        // -----------------------
        // Helper: normalize to digits only; return null if empty
        $normalizePhone = function ($value) {
            if (is_null($value) || $value === '') return null;
            $digits = preg_replace('/\D+/', '', $value);
            if ($digits === '') return null;
            // remove leading 0 if present (UI expects no leading 0)
            if (Str::startsWith($digits, '0')) {
                $digits = ltrim($digits, '0');
            }
            // If after trimming we have nothing, return null
            return $digits === '' ? null : $digits;
        };

        $data['contact_number'] = $normalizePhone($data['contact_number'] ?? null);
        $data['secondary_contact_number'] = $normalizePhone($data['secondary_contact_number'] ?? null);

        // If contact_number ended up null (shouldn't happen since it's required), throw validation-like response
        if (empty($data['contact_number'])) {
            return back()->withErrors(['contact_number' => 'Invalid contact number provided.']);
        }

        // -----------------------
        // Ensure personal fields exist (avoid NOT NULL DB errors)
        // -----------------------
        $data['place_of_birth'] = $data['place_of_birth'] ?? '';
        $data['religion'] = $data['religion'] ?? '';
        $data['nationality'] = $data['nationality'] ?? '';
        $data['occupation'] = $data['occupation'] ?? '';

        // Ensure suffix exists
        if (empty($data['suffix'])) $data['suffix'] = '';

        // -----------------------
        // Hash password
        // -----------------------
        $data['password'] = Hash::make($data['password']);

        // default registration status
        $data['registration_status'] = 'Pending';

        // -----------------------
        // Handle file upload (if provided) - store binary into LONGBLOB column
        // -----------------------
        if ($request->hasFile('proof')) {
            $file = $request->file('proof');

            // Read raw binary contents. This is what will be stored into a LONGBLOB column.
            // Make sure your DB column `proof` is LONGBLOB.
            $binary = file_get_contents($file->getRealPath());

            // Store binary and helpful meta fields (optional but recommended)
            $data['proof'] = $binary;
            $data['proof_name'] = $file->getClientOriginalName();
            $data['proof_mime'] = $file->getClientMimeType();
        } else {
            $data['proof'] = null;
            $data['proof_name'] = null;
            $data['proof_mime'] = null;
        }

        // created_at (table has created_at but not necessarily updated_at)
        $data['created_at'] = now();

        // -----------------------
        // Prepare final data for insertion
        // -----------------------
        $saveData = [
            'last_name' => $data['last_name'] ?? '',
            'first_name' => $data['first_name'] ?? '',
            'middle_name' => $data['middle_name'] ?? '',
            'suffix' => $data['suffix'] ?? '',

            // DB expects numeric/integer - if null, pass null (so INSERT uses NULL)
            // Contact numbers stored as strings of digits, but column type may be INT. We pass null when missing.
            'contact_number' => $data['contact_number'],
            'secondary_contact_number' => $data['secondary_contact_number'],

            'email' => $data['email'] ?? null,
            'password' => $data['password'] ?? null,

            'house_number' => $data['house_number'] ?? null,
            'street' => $data['street'] ?? null,
            'phase' => $data['phase'] ?? null,
            'package' => $data['package'] ?? null,
            'barangay' => $data['barangay'] ?? null,
            'city' => $data['city'] ?? null,
            'province' => $data['province'] ?? null,

            // personal info fields
            'place_of_birth' => $data['place_of_birth'],
            'religion' => $data['religion'],
            'nationality' => $data['nationality'],
            'occupation' => $data['occupation'],

            'sex' => $data['sex'] ?? null,
            // 'birthdate' may be null; controller leaves it null when not provided
            'birthdate' => $data['birthdate'] ?? null,
            'civil_status' => $data['civil_status'] ?? null,

            // fk_role_id: ensure integer or default to 1
            'fk_role_id' => isset($data['fk_role_id']) && is_numeric($data['fk_role_id']) ? intval($data['fk_role_id']) : 1,

            'proof' => $data['proof'] ?? null,
            'registration_status' => $data['registration_status'] ?? 'Pending',
            'created_at' => $data['created_at'],
        ];

        // -----------------------
        // Insert record
        // -----------------------
        $registration = RegistrationReq::create($saveData);

        return redirect()->route('login')->with('success', 'Registration request submitted. Please wait for approval.');
    }
}
