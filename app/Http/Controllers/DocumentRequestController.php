<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Carbon\Carbon;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\UserCredential;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class DocumentRequestController extends Controller
{
    public function index(Request $request)
    {
        $authUser = $request->user();

        if (! $authUser) {
            \Log::info('DocumentRequestController@index - no authenticated user');
            return redirect()->route('login');
        }

        $userId = null;

        try {
            if (method_exists($authUser, 'getKey')) {
                $userId = $authUser->getKey();
            }

            if (! $userId) {
                if (isset($authUser->id)) $userId = $authUser->id;
                elseif (isset($authUser->user_id)) $userId = $authUser->user_id;
                elseif (isset($authUser->fk_user_id)) $userId = $authUser->fk_user_id;
            }

            if (! $userId && method_exists($authUser, 'user')) {
                $related = $authUser->user;
                if ($related) {
                    $userId = $related->getKey() ?? ($related->user_id ?? $related->id ?? null);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('DocumentRequestController@index - error resolving user id: ' . $e->getMessage());
        }

        \Log::info('DocumentRequestController@index - resolved user id: ' . json_encode($userId));

        if (! $userId) {
            \Log::warning('DocumentRequestController@index - cannot resolve user id for authenticated user; aborting.');
            return Inertia::render('User/Resident/R_Notification_Request', [
                'documentRequests' => [],
                'document_requests' => [],
                'eventRequests' => [],
                'event_requests' => [],
            ]);
        }

        // Eager-load related tables: documentType, user, userCredential
        $rows = DocumentRequest::with(['documentType', 'user', 'userCredential'])
            ->where('fk_user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        \Log::info('DocumentRequestController@index - fetched rows count: ' . $rows->count());

        // helper to map a raw row -> shared presentation array
        $mapRow = function ($r) {
            // processing_fee accessor already handles applied_processing_fee / documentType lookup
            $amountNumeric = $r->processing_fee ?? $r->applied_processing_fee ?? ($r->documentType?->processing_fee ?? null);

            // Name fallback: prefer the column on document_requests, otherwise fall back to users table via relation
            $firstName = $r->first_name ?? $r->user?->first_name ?? null;
            $middleName = $r->middle_name ?? $r->user?->middle_name ?? null;
            $lastName = $r->last_name ?? $r->user?->last_name ?? null;
            $suffix = $r->suffix ?? $r->user?->suffix ?? null;

            // Build display name (Title case)
            $normalize = function ($s) {
                $s = trim((string) $s);
                if ($s === '') return null;
                $parts = preg_split('/\s+/', $s, -1, PREG_SPLIT_NO_EMPTY);
                $parts = array_map(function ($w) {
                    $w = mb_strtolower($w);
                    $first = mb_strtoupper(mb_substr($w, 0, 1));
                    $rest  = mb_substr($w, 1);
                    return $first . $rest;
                }, $parts);
                return implode(' ', $parts);
            };

            $parts = array_filter([
                $normalize($firstName),
                $normalize($middleName),
                $normalize($lastName),
                $normalize($suffix),
            ]);

            $displayName = implode(' ', $parts);

            // Contact number fallback: document_request -> userCredential -> users table
            $contactNumber = $r->contact_number
                ?? $r->userCredential?->contact_number
                ?? $r->user?->contact_number
                ?? null;

            return [
                'id' => $r->doc_request_id,
                'requestNumber' => $r->doc_request_ticket,
                'doc_request_ticket' => $r->doc_request_ticket,
                'title' => $r->documentType?->document_name ?? $r->purpose ?? 'Request',
                'date' => $r->created_at?->format('M d, Y'),
                'time' => $r->created_at?->format('g:i A'),
                'status' => strtoupper($r->status ?? 'PENDING'),
                'type' => $r->fk_document_type_id ? 'document' : 'event',
                'amount' => $amountNumeric !== null ? number_format((float)$amountNumeric, 2, '.', '') : null,
                'processing_fee' => $amountNumeric !== null ? (float)$amountNumeric : null,
                'document_type' => $r->documentType ? [
                    'document_type_id' => $r->documentType->document_type_id,
                    'document_name' => $r->documentType->document_name,
                    'processing_fee' => $r->documentType->processing_fee,
                ] : null,
                // include user-facing info
                'name' => $displayName,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'suffix' => $suffix,
                'contact_number' => $contactNumber,
            ];
        };

        // split rows into documents and events
        $documents = $rows->filter(fn($r) => (bool) $r->fk_document_type_id)
            ->map($mapRow)
            ->values();

        $events = $rows->filter(fn($r) => ! (bool) $r->fk_document_type_id)
            ->map($mapRow)
            ->values();

        $target = $request->query('target', $request->route('target') ?: 'document');
        $component = ($target === 'event' || $target === 'events')
            ? 'User/Resident/E_Notification_Request'
            : 'User/Resident/R_Notification_Request';

        return Inertia::render($component, [
            'documentRequests' => $documents,
            'document_requests' => $documents,
            'eventRequests' => $events,
            'event_requests' => $events,
        ]);
    }

    public function docuReq(Request $request)
    {
        $authUser = $request->user();

        // Quick role check (adjust allowed roles to your app)
        $allowedRoles = [3]; // approver role id(s)
        $userRole = $authUser->fk_role_id ?? $authUser->role_id ?? null;

        if (! in_array($userRole, $allowedRoles, true)) {
            abort(403, 'Unauthorized.');
        }

        $requestedStatus = $request->query('status', 'Pending');

        // Eager-load documentType, user and userCredential relationships
        $query = DocumentRequest::with(['documentType', 'user', 'userCredential'])->orderBy('created_at', 'desc');

        if (is_string($requestedStatus) && strtolower($requestedStatus) !== 'all') {
            $statusFilter = strtoupper($requestedStatus);
            $query->where('status', $statusFilter);
        }

        $rows = $query->get();

        // Also fetch all document types once (for mapping / selection in UI)
        $allDocumentTypes = DocumentType::orderBy('document_name')->get();

        // Build a map id => name (useful on frontend)
        $documentTypesMap = $allDocumentTypes->pluck('document_name', 'document_type_id')->toArray();

        $documentRequests = $rows->map(function ($r) {
            // relationship shortcuts
            $docType = $r->documentType;
            $user = $r->user;
            $credential = $r->userCredential;

            // build a small object for document_type
            $documentTypeObj = $docType ? [
                'id' => $docType->document_type_id,
                'name' => $docType->document_name,
                'processing_fee' => isset($docType->processing_fee) ? (float)$docType->processing_fee : null,
            ] : [
                'id' => $r->fk_document_type_id,
                'name' => null,
                'processing_fee' => null,
            ];

            // --- Name normalization/fix with fallback to user table ---
            $rawFirst  = trim((string) ($r->first_name ?? $user?->first_name ?? ''));
            $rawMiddle = trim((string) ($r->middle_name ?? $user?->middle_name ?? ''));
            $rawLast   = trim((string) ($r->last_name ?? $user?->last_name ?? ''));
            $rawSuffix = trim((string) ($r->suffix ?? $user?->suffix ?? ''));

            if ($rawFirst !== '') {
                $parts = preg_split('/\s+/', $rawFirst, -1, PREG_SPLIT_NO_EMPTY);
                if (count($parts) > 1 && empty($rawLast)) {
                    $firstCandidate = array_shift($parts);
                    $lastCandidate  = array_pop($parts);
                    $middleCandidate = count($parts) ? implode(' ', $parts) : $rawMiddle;

                    $rawFirst  = $firstCandidate;
                    $rawLast   = $lastCandidate;
                    if (empty($rawMiddle)) {
                        $rawMiddle = $middleCandidate;
                    }
                } elseif (count($parts) > 1 && $rawLast !== '' ) {
                    if (strcasecmp(end($parts), $rawLast) === 0) {
                        $rawFirst = array_shift($parts);
                        if (empty($rawMiddle) && count($parts) > 0) {
                            array_pop($parts);
                            $rawMiddle = count($parts) ? implode(' ', $parts) : $rawMiddle;
                        }
                    }
                }
            }

            if ($rawMiddle !== '' && $rawLast !== '') {
                $pattern = '/\b' . preg_quote($rawLast, '/') . '$/i';
                if (preg_match($pattern, $rawMiddle)) {
                    $rawMiddle = trim(preg_replace($pattern, '', $rawMiddle));
                }
            }

            $normalize = function ($s) {
                $s = trim((string) $s);
                if ($s === '') return '';
                $words = preg_split('/\s+/', $s, -1, PREG_SPLIT_NO_EMPTY);
                $words = array_map(function ($w) {
                    $w = mb_strtolower($w);
                    $first = mb_strtoupper(mb_substr($w, 0, 1));
                    $rest  = mb_substr($w, 1);
                    return $first . $rest;
                }, $words);
                return implode(' ', $words);
            };

            $first  = $normalize($rawFirst);
            $middle = $normalize($rawMiddle);
            $last   = $normalize($rawLast);
            $suffix = $normalize($rawSuffix);

            $nameParts = array_filter([$first, $middle, $last, $suffix], function ($p) {
                return $p !== '' && $p !== null;
            });
            $displayName = implode(' ', $nameParts);
            // --- Name normalization/fix ends here ---

            // Contact number fallback: explicit -> credential -> user
            $contactNumber = $r->contact_number ?? $credential?->contact_number ?? $user?->contact_number ?? null;

            return [
                'doc_request_id' => $r->doc_request_id,
                'doc_request_ticket' => $r->doc_request_ticket,
                'fk_user_id' => $r->fk_user_id,
                'last_name' => $r->last_name ?? $user?->last_name,
                'first_name' => $r->first_name ?? $user?->first_name,
                'middle_name' => $r->middle_name ?? $user?->middle_name,
                'suffix' => $r->suffix ?? $user?->suffix,
                // Send the normalized display name (First Middle Last [Suffix])
                'name' => $displayName,
                'birthdate' => $r->birthdate ?? $user?->birthdate,
                'sex' => $r->sex ?? $user?->sex,
                'civil_status' => $r->civil_status ?? $user?->civil_status,
                'address' => $r->address ?? ($user?->house_number ? ($user->house_number . ' ' . ($user->street ?? '')) : null),
                'contact_number' => $contactNumber,
                // model column is valid_id_content (not valid_id_path)
                // 'valid_id_content' => $r->valid_id_content,
                'has_valid_id' => !empty($r->valid_id_content),
                'valid_id_url' => url("/document-requests/{$r->doc_request_id}/valid-id"),

                'applied_processing_fee' => $r->applied_processing_fee,
                'purpose' => $r->purpose,
                'pickup_item' => $r->pickup_item,
                'pickup_location' => $r->pickup_location,
                'pickup_start' => $r->pickup_start,
                'pickup_end' => $r->pickup_end,
                'person_to_look' => $r->person_to_look,
                'status' => $r->status,
                'fk_approver_id' => $r->fk_approver_id,
                'reviewed_at' => $r->reviewed_at,
                'created_at' => $r->created_at?->toDateTimeString(),
                // Attach the document type object derived from DocumentType model
                'document_type' => $documentTypeObj,
            ];
        });

        return Inertia::render('Admin/Approver/A_Document_Request', [
            'document_requests' => $documentRequests,
            // convenience props in case frontend needs them
            'document_types' => $allDocumentTypes, // full collection (serialize-friendly)
            'document_types_map' => $documentTypesMap, // id => name
        ]);
    }

    private function looksLikeBase64(string $s): bool
    {
        // Strict base64 check (no false positives)
        if ($s === '') return false;
        if (!preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $s)) return false;
        $decoded = base64_decode($s, true);
        return $decoded !== false;
    }

    /**
     * Return the stored valid_id_content as an inline file (image/pdf/other).
     */
    public function validIdContent(Request $request, $id)
    {
        $r = \App\Models\DocumentRequest::findOrFail($id);

        $content = $r->valid_id_content;
        if (empty($content)) {
            abort(404, 'No valid id uploaded for this request.');
        }

        // If the content is a data URI: data:<mime>;base64,<data>
        if (preg_match('/^data:(.*?);base64,(.*)$/s', $content, $m)) {
            $mime = $m[1] ?: 'application/octet-stream';
            $binary = base64_decode($m[2]);
        } elseif ($this->looksLikeBase64($content)) {
            // Plain base64 stored in DB
            $binary = base64_decode($content);
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->buffer($binary) ?: 'application/octet-stream';
        } else {
            // Binary blob stored directly
            $binary = $content; // may already be binary
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->buffer($binary) ?: 'application/octet-stream';
        }

        // derive extension for filename
        $ext = explode('/', $mime)[1] ?? 'bin';
        $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', ($r->doc_request_ticket ?? "valid_id_{$id}"));

        return response($binary, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => "inline; filename=\"{$safeName}.{$ext}\"",
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }


    public function approve(Request $request, $id)
    {
        $authUser = $request->user();
        if (! $authUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $data = $request->validate([
            'pickup_item'     => ['nullable', 'string', 'max:255'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'pickup_start'    => ['nullable', 'date_format:Y-m-d H:i:s'],
            'pickup_end'      => ['nullable', 'date_format:Y-m-d H:i:s'],
            'person_to_look'  => ['nullable', 'string', 'max:255'],
            'status'          => ['required', 'string', 'in:Approved,Rejected,Pending'],
            'fk_approver_id'  => ['nullable'],
            'reviewed_at'     => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);

        $doc = DocumentRequest::where('doc_request_id', $id)->firstOrFail();

        $update = [
            'pickup_item'     => $data['pickup_item'] ?? $doc->pickup_item,
            'pickup_location' => $data['pickup_location'] ?? $doc->pickup_location,
            'pickup_start'    => $data['pickup_start'] ?? $doc->pickup_start,
            'pickup_end'      => $data['pickup_end'] ?? $doc->pickup_end,
            'person_to_look'  => $data['person_to_look'] ?? $doc->person_to_look,
            'status'          => $data['status'],
            'fk_approver_id'  => $data['fk_approver_id'] ?? $authUser->getKey(),
            'reviewed_at'     => $data['reviewed_at'] ?? Carbon::now()->toDateTimeString(),
        ];

        DB::transaction(function () use ($doc, $update) {
            $doc->update($update);
        });

        $doc = $doc->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Request approved successfully.',
            'data'    => [
                'doc_request_id'  => $doc->doc_request_id,
                'doc_request_ticket' => $doc->doc_request_ticket,
                'status' => $doc->status,
                'pickup_item' => $doc->pickup_item,
                'pickup_location' => $doc->pickup_location,
                'pickup_start' => $doc->pickup_start,
                'pickup_end' => $doc->pickup_end,
                'person_to_look' => $doc->person_to_look,
                'fk_approver_id' => $doc->fk_approver_id,
                'reviewed_at' => $doc->reviewed_at,
                'updated_at' => $doc->updated_at?->toDateTimeString(),
            ],
        ]);
    }

    public function reject(Request $request, $id)
    {
        $authUser = $request->user();
        if (! $authUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $data = $request->validate([
            'status'         => ['required', 'string', 'in:Approved,Rejected,Pending'],
            'fk_approver_id' => ['nullable'],
            'reviewed_at'    => ['nullable', 'date_format:Y-m-d H:i:s'],
            // optionally validate rejection_reason if you add that in front-end payload
        ]);

        $doc = DocumentRequest::where('doc_request_id', $id)->firstOrFail();

        $update = [
            'status'         => $data['status'],
            'fk_approver_id' => $data['fk_approver_id'] ?? $authUser->getKey(),
            'reviewed_at'    => $data['reviewed_at'] ?? Carbon::now()->toDateTimeString(),
        ];

        DB::transaction(function () use ($doc, $update) {
            $doc->update($update);
        });

        $doc = $doc->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Request rejected successfully.',
            'data'    => [
                'doc_request_id' => $doc->doc_request_id,
                'doc_request_ticket' => $doc->doc_request_ticket,
                'status' => $doc->status,
                'fk_approver_id' => $doc->fk_approver_id,
                'reviewed_at' => $doc->reviewed_at,
                'updated_at' => $doc->updated_at?->toDateTimeString(),
            ],
        ]);
    }

    public function create()
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $fk_user_id = $user->user_id ?? Auth::id();

        $credential = UserCredential::where('fk_user_id', $fk_user_id)->first();

        return Inertia::render('Document/Create', [
            'user' => $user,
            'userCredential' => $credential ? $credential->only(['contact_number', 'secondary_contact_number']) : null,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'fk_document_type_id' => ['nullable', 'integer', 'exists:document_types,document_type_id'],
            'document_name' => ['nullable', 'string', 'max:150'],
            'last_name' => ['nullable', 'string', 'max:50'],
            'first_name' => ['nullable', 'string', 'max:50'],
            'middle_name' => ['nullable', 'string', 'max:20'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'birthdate' => ['nullable', 'date'],
            'sex' => ['nullable', Rule::in(['Male','Female'])],
            'civil_status' => ['nullable', Rule::in(['Single','Married','Widowed','Separated'])],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'purpose' => ['nullable', 'string'],
            'id_type' => ['nullable', 'string', 'max:100'],

            // Accept the uploaded file(s). We will read the bytes and save into LONGBLOB.
            'valid_id_content' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf','max:10240'],
            // keep legacy fields if frontend still sends them
            'id_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf','max:10240'],
            'id_back'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf','max:10240'],

            // id number fields
            'valid_id_number' => ['nullable', 'string', 'max:255'],
            'id_number' => ['nullable', 'string', 'max:255'],

            'pickup_item'         => ['nullable', 'string', 'max:255'],
            'pickup_location'     => ['nullable', 'string', 'max:255'],
            'pickup_start'        => ['nullable', 'date'],
            'pickup_end'          => ['nullable', 'date'],
            'person_to_look'      => ['nullable', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $fk_user_id = $user->user_id ?? $user->id ?? Auth::id();

        // Resolve document type id by name if necessary
        $fk_document_type_id = $request->input('fk_document_type_id');
        if (empty($fk_document_type_id) && $request->filled('document_name')) {
            $docType = DocumentType::where('document_name', $request->input('document_name'))->first();
            if ($docType) {
                $fk_document_type_id = $docType->document_type_id;
            }
        }

        // Contact number priority
        $contactNumber = $request->input('contact_number');
        $credential = $user->credential ?? UserCredential::where('fk_user_id', $fk_user_id)->first();

        if (empty($contactNumber)) {
            if ($credential && !empty($credential->contact_number)) {
                $contactNumber = $credential->contact_number;
            } elseif (!empty($user->contact_number)) {
                $contactNumber = $user->contact_number;
            }
        }

        if (empty($contactNumber)) {
            return back()
                ->withInput()
                ->withErrors(['contact_number' => 'Contact number is required. Please provide it in the form or add it to your profile.']);
        }

        // ===== Read raw bytes for the valid_id_content LONGBLOB column =====
        $validIdContentBinary = null;

        // Priority: 'valid_id_content' (sent by frontend) -> 'id_front' -> 'id_back'
        if ($request->hasFile('valid_id_content')) {
            $uploaded = $request->file('valid_id_content');
            $validIdContentBinary = file_get_contents($uploaded->getRealPath());
        } elseif ($request->hasFile('id_front')) {
            $uploaded = $request->file('id_front');
            $validIdContentBinary = file_get_contents($uploaded->getRealPath());
        } elseif ($request->hasFile('id_back')) {
            $uploaded = $request->file('id_back');
            $validIdContentBinary = file_get_contents($uploaded->getRealPath());
        }

        $appliedFee = 0.00;
        if ($fk_document_type_id) {
            $appliedFee = optional(DocumentType::find($fk_document_type_id))->processing_fee ?? 0.00;
        }

        // Temporary random token (replaced inside transaction with sequential ticket)
        $ticket = strtoupper(Str::random(10));
        $docRequest = null;

        // Build the base data array with values we want to populate.
        $data = [
            'doc_request_ticket'     => $ticket,
            'fk_user_id'             => $fk_user_id,
            'fk_document_type_id'    => $fk_document_type_id,
            'last_name'              => $request->input('last_name') ?? $user->last_name ?? null,
            'first_name'             => $request->input('first_name') ?? $user->first_name ?? $user->name ?? null,
            'middle_name'            => $request->input('middle_name') ?? $user->middle_name ?? null,
            'suffix'                 => $request->input('suffix') ?? $user->suffix ?? null,
            'birthdate'              => $request->input('birthdate') ?? $user->birthdate ?? null,
            'sex'                    => $request->input('sex') ?? $user->sex ?? null,
            'civil_status'           => $request->input('civil_status') ?? $user->civil_status ?? null,
            'house_number'           => $request->input('house_number') ?? $user->house_number ?? null,
            'phase'                  => $request->input('phase') ?? $user->phase ?? null,
            'package'                => $request->input('package') ?? $user->package ?? null,
            'address'                => $request->input('address') ?? ($user->house_number ? ($user->house_number . ' ' . ($user->street ?? '')) : null),
            'contact_number'         => $contactNumber,
            'email'                  => $request->input('email') ?? $credential?->email ?? $user->email ?? null,

            // IMPORTANT: put the RAW binary into the data array so it goes into the LONGBLOB column
            'valid_id_content'       => $validIdContentBinary,

            // store ID number (prefer valid_id_number input, fallback to id_number)
            'valid_id_number'        => $request->input('valid_id_number') ?? $request->input('id_number') ?? null,

            'applied_processing_fee' => $appliedFee,
            'purpose'                => $request->input('purpose'),
            'pickup_item'            => $request->input('pickup_item', 'To be confirmed'),
            'pickup_location'        => $request->input('pickup_location', 'To be confirmed'),
            'pickup_start'           => $request->input('pickup_start') ? $request->input('pickup_start') : now(),
            'pickup_end'             => $request->input('pickup_end') ? $request->input('pickup_end') : now()->addDay(),
            'person_to_look'         => $request->input('person_to_look', 'To be assigned'),
            'status'                 => 'Pending',
        ];

        // if first_name still empty, derive from user->name
        if (empty($data['first_name']) && !empty($user->name)) {
            $parts = preg_split('/\s+/', trim($user->name));
            if (count($parts) === 1) {
                $data['first_name'] = $parts[0];
            } elseif (count($parts) === 2) {
                $data['first_name'] = $parts[0];
                $data['last_name']  = $parts[1];
            } else {
                $data['first_name']  = array_shift($parts);
                $data['last_name']   = array_pop($parts);
                if (empty($data['middle_name'])) {
                    $data['middle_name'] = implode(' ', $parts);
                }
            }
        }

        // Transaction: compute next sequential numeric ticket and create the record.
        DB::transaction(function () use (&$docRequest, $data, $user, $credential) {
            $tickets = DB::table('document_requests')
                ->whereRaw("doc_request_ticket REGEXP '[0-9]+'")
                ->lockForUpdate()
                ->pluck('doc_request_ticket');

            $maxNum = 0;
            foreach ($tickets as $t) {
                if (preg_match('/\d+/', $t, $m)) {
                    $num = intval($m[0]);
                    if ($num > $maxNum) $maxNum = $num;
                }
            }

            $next = $maxNum + 1;
            $ticket = 'DOC-' . str_pad($next, 3, '0', STR_PAD_LEFT);

            $model = new DocumentRequest();
            $fillable = $model->getFillable();
            $casts = $model->getCasts();

            $dataWithTicket = [];
            foreach ($fillable as $col) {
                if ($col === 'doc_request_ticket') {
                    $dataWithTicket[$col] = $ticket;
                    continue;
                }

                if (array_key_exists($col, $data)) {
                    $value = $data[$col];
                } elseif (isset($user->{$col})) {
                    $value = $user->{$col};
                } elseif ($credential && isset($credential->{$col})) {
                    $value = $credential->{$col};
                } else {
                    if (isset($casts[$col])) {
                        $cast = strtolower($casts[$col]);
                        if (strpos($cast, 'bool') !== false || $cast === 'boolean') {
                            $value = false;
                        } elseif (strpos($cast, 'float') !== false || strpos($cast, 'double') !== false) {
                            $value = 0.0;
                        } elseif ($cast === 'int' || $cast === 'integer') {
                            $value = 0;
                        } elseif (in_array($cast, ['date','datetime','immutable_date','immutable_datetime'])) {
                            $value = null;
                        } else {
                            $value = '';
                        }
                    } elseif (preg_match('/_id$/', $col)) {
                        $value = null;
                    } else {
                        $value = '';
                    }
                }

                $dataWithTicket[$col] = $value;
            }

            // create the record using only fillable columns
            $docRequest = DocumentRequest::create($dataWithTicket);
        });

        // after $docRequest is created:
        $ticket = $docRequest->doc_request_ticket;

        if ($request->header('X-Inertia')) {
            return Inertia::render('User/Resident/R_Document_Request_Select', [
                'ticket' => $ticket,
            ])->with('success', 'Document request submitted.');
        }

        $flashData = ['success' => 'Document request submitted.', 'ticket' => $docRequest->doc_request_ticket];

        if ($request->header('X-Inertia')) {
            return redirect()->route('document_request_select_resident')->with($flashData);
        }

        return redirect()->back()
            ->with('success', 'Document request submitted.')
            ->with('ticket', $docRequest->doc_request_ticket);
    }



}
