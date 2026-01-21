<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\RegistrationReq;
use App\Models\User;
use App\Models\UserCredential;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class RegisterRequestController extends Controller
{
    /**
     * Display a listing of registration requests for the Inertia page.
     */
    public function index()
    {
        // Fetch only requests with registration_status = 'pending'
        $requests = RegistrationReq::where('registration_status', 'pending')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($r) {
                // Build full name safely
                $parts = array_filter([
                    $r->first_name ?? null,
                    $r->middle_name ?? null,
                    $r->last_name ?? null,
                    $r->suffix ?? null,
                ]);
                $fullName = implode(' ', $parts) ?: 'Unknown';

                $roleText = ((int) ($r->fk_role_id ?? 0) === 1) ? 'Resident' : 'Official';

                // compute age from birthdate if available
                $age = null;
                if (!empty($r->birthdate)) {
                    try {
                        $age = Carbon::parse($r->birthdate)->age;
                    } catch (\Throwable $e) {
                        $age = null;
                    }
                } elseif (!empty($r->age)) {
                    $age = $r->age;
                }

                // Determine phase/package
                $phase = $r->phase ?? null;
                $package = $r->package ?? null;
                if ((empty($phase) || empty($package)) && !empty($r->phase_package ?? null)) {
                    if (preg_match('/(Phase\s*\d+)/i', $r->phase_package, $pmatch)) {
                        $phase = $pmatch[1];
                    }
                    if (preg_match('/(Package\s*\d+)/i', $r->phase_package, $kmatch)) {
                        $package = $kmatch[1];
                    }
                    if ((empty($phase) || empty($package)) && strpos($r->phase_package, ',') !== false) {
                        [$p1, $p2] = array_map('trim', explode(',', $r->phase_package, 2));
                        if (empty($phase)) $phase = $p1;
                        if (empty($package)) $package = $p2 ?? $package;
                    }
                }

                // Build a friendly address from available fields
                $addressParts = array_filter([
                    $r->house_number ?? null,
                    $r->street ?? null,
                    $r->phase ?? null,
                    $r->package ?? null,
                    $r->barangay ?? null,
                    $r->city ?? null,
                    $r->province ?? null,
                ]);
                $address = implode(', ', $addressParts);

                // Determine if proof blob exists and detect mime type
                $hasProof = !is_null($r->proof) && $r->proof !== '';
                $proofMime = null;
                if ($hasProof) {
                    try {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($finfo !== false) {
                            $detected = finfo_buffer($finfo, $r->proof);
                            if ($detected) {
                                $proofMime = $detected;
                            }
                            finfo_close($finfo);
                        }
                    } catch (\Throwable $e) {
                        $proofMime = null;
                    }
                }

                // craft a URL that streams the proof blob when requested
                $proofUrl = $hasProof ? route('admin.register_requests.proof', $r->registration_request_id) : null;

                return [
                    'id' => $r->registration_request_id,
                    'name' => $fullName,
                    'role' => $roleText,
                    'description' => $r->profile_description ?? $r->description ?? '',
                    'date' => $r->created_at ? Carbon::parse($r->created_at)->format('m/d/Y') : null,
                    'date_raw' => $r->created_at ? Carbon::parse($r->created_at)->toDateTimeString() : null,
                    'birthdate' => $r->birthdate ?? '',
                    'age' => $age !== null ? (string) $age : null,
                    'sex' => $r->sex ?? '',
                    'civilStatus' => $r->civil_status ?? '',
                    'contact' => $r->contact_number ?? '',
                    'secondary_contact' => $r->secondary_contact_number ?? '',
                    'email' => $r->email ?? '',
                    'occupation' => $r->occupation ?? '',
                    'yearsInBarangay' => $r->years_in_barangay ?? '',
                    'phase' => $phase ?? '',
                    'package' => $package ?? '',
                    'address' => $address,
                    'registration_status' => $r->registration_status ?? null,
                    'offenses' => $r->offense_type ?? null,
                    'admin_comment' => $r->admin_feedback ?? null,

                    // proof related fields for frontend:
                    'proof' => $proofUrl,
                    'proof_mime' => $proofMime,
                    'proof_raw' => $hasProof ? 'blob' : null,
                ];
            });

        return Inertia::render('Admin/System_Admin/S_Register_Request', [
            'registerRequests' => $requests,
        ]);
    }

    /**
     * Stream proof blob for a given registration request id.
     */
    public function proof($id)
    {
        $r = RegistrationReq::where('registration_request_id', $id)->first();

        if (!$r || empty($r->proof)) {
            abort(404, 'Proof not found.');
        }

        $blob = $r->proof; // LONGBLOB binary string

        // Detect mime type
        $mime = 'application/octet-stream';
        try {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_buffer($finfo, $blob);
                if ($detected) $mime = $detected;
                finfo_close($finfo);
            }
        } catch (\Throwable $e) {
            // keep default mime
        }

        $filename = 'proof_' . $id;
        return response($blob, 200)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    /**
     * Approve a registration request: set registration_status => 'approved'
     * and move data from registration_requests into `users` and `user_credentials`.
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'comment' => 'nullable|string',
            'offenses' => 'nullable|array',
            'offenses.*' => 'string',
            'contact_number' => 'nullable|string',
            'secondary_contact_number' => 'nullable|string',
        ]);

        try {
            $result = DB::transaction(function () use ($id, $request) {
                $r = RegistrationReq::where('registration_request_id', $id)->firstOrFail();

                if (strtolower($r->registration_status ?? '') === 'approved') {
                    throw new \Exception('This request is already approved.');
                }

                // prepare model metadata
                $userModel = new User();
                $userFillable = $userModel->getFillable();
                $userPrimary = $userModel->getKeyName(); // 'user_id'

                $credModel = new UserCredential();
                $credFillable = $credModel->getFillable();
                $credPrimary = $credModel->getKeyName(); // 'user_cred_id'

                $rAttributes = $r->getAttributes();

                // Build user data: take only keys that are fillable on User
                $userData = [];
                if (!empty($userFillable)) {
                    $userData = array_intersect_key($rAttributes, array_flip($userFillable));
                }

                // friendly fallbacks
                if (in_array('profile_description', $userFillable)) {
                    $userData['profile_description'] = $r->profile_description ?? $r->description ?? null;
                }
                if (in_array('first_name', $userFillable) && isset($rAttributes['first_name'])) {
                    $userData['first_name'] = $r->first_name;
                }
                if (in_array('last_name', $userFillable) && isset($rAttributes['last_name'])) {
                    $userData['last_name'] = $r->last_name;
                }

                Log::debug('Approve: creating user', ['userData' => $userData]);

                $user = User::create($userData);

                if (!$user || empty($user->{$userPrimary})) {
                    throw new \Exception('Failed to create user record. Primary key ['.$userPrimary.'] not returned.');
                }

                // Build credential data safely
                $credData = [];
                if (!empty($credFillable)) {
                    $credData = array_intersect_key($rAttributes, array_flip($credFillable));
                }

                // ensure fk_user_id is set
                if (in_array('fk_user_id', $credFillable)) {
                    $credData['fk_user_id'] = $user->{$userPrimary};
                } else {
                    $credData['fk_user_id'] = $user->{$userPrimary};
                }

                // contact override from request preferred over registration row
                if (in_array('contact_number', $credFillable)) {
                    $credData['contact_number'] = $request->input('contact_number') ?? $r->contact_number ?? null;
                }
                if (in_array('secondary_contact_number', $credFillable)) {
                    $credData['secondary_contact_number'] = $request->input('secondary_contact_number') ?? $r->secondary_contact_number ?? null;
                }
                if (in_array('email', $credFillable)) {
                    $credData['email'] = $r->email ?? null;
                }

                if (in_array('password', $credFillable)) {
                    $raw = $r->password ?? null;
                    // If raw exists, hash it (safe default). If it appears already hashed,
                    // Hash::needsRehash() expects a hash; use a simple heuristic:
                    if (!empty($raw)) {
                        // If string length looks like a bcrypt hash (starts with $2y$ or $2b$), keep as-is
                        if (is_string($raw) && (strpos($raw, '$2y$') === 0 || strpos($raw, '$2b$') === 0)) {
                            $credData['password'] = $raw;
                        } else {
                            $credData['password'] = \Illuminate\Support\Facades\Hash::make($raw);
                        }
                    } else {
                        $credData['password'] = null;
                    }
                }

                Log::debug('Approve: creating credential', ['credData' => array_filter($credData)]);

                $userCred = UserCredential::create($credData);

                if (!$userCred || empty($userCred->{$credPrimary})) {
                    throw new \Exception('Failed to create user credentials. Primary key ['.$credPrimary.'] missing or DB error.');
                }

                // update registration request to approved (use the canonical value your app expects)
                $r->registration_status = 'approved'; // or 'Approved' if that's your canonical value

                if (Schema::hasColumn($r->getTable(), 'user_id')) {
                    $r->user_id = $user->{$userPrimary};
                }

                if (Schema::hasColumn($r->getTable(), 'updated_at')) {
                    $r->updated_at = now();
                }

                $r->save();

                return [
                    'user_id' => $user->{$userPrimary},
                    'user_cred_id' => $userCred->{$credPrimary},
                ];
            });

            if ($request->header('X-Inertia')) {
                return redirect()->back()->with(['success' => 'Request approved and user created.']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Request approved and user created.',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('Approve error: '.$e->getMessage(), ['id' => $id, 'exception' => $e]);

            if ($request->header('X-Inertia')) {
                return redirect()->back()->with([
                    'success' => false,
                    'error' => 'Could not approve request: ' . $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Could not approve request.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Reject a registration request: remove the row from registration_requests table.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'nullable|string',
            'comment' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($id, $request) {
                $r = RegistrationReq::where('registration_request_id', $id)->firstOrFail();

                if (strtolower($r->registration_status ?? '') === 'approved') {
                    throw new \Exception('Cannot reject/delete an already approved request.');
                }

                // Permanently delete the registration request row
                $r->delete();
            });

            if ($request->header('X-Inertia')) {
                return redirect()->back()->with('success', 'Request rejected and removed.');
            }

            return response()->json([
                'success' => true,
                'message' => 'Request rejected and removed.',
            ]);
        } catch (\Throwable $e) {
            if ($request->header('X-Inertia')) {
                return redirect()->back()->with('error', 'Could not reject/delete request: ' . $e->getMessage());
            }

            return response()->json([
                'success' => false,
                'message' => 'Could not reject request.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
