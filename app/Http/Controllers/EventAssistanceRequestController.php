<?php

namespace App\Http\Controllers;

use App\Models\EventAssistanceRequest;
use App\Models\EventAssistanceRequestItem;
use App\Models\EventAssistanceAvailableItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class EventAssistanceRequestController extends Controller
{
    public function store(Request $request)
    {
        try {
            // allowed enum values (copy your enum values exactly)
            $allowedPurposes = [
                'Personal Celebration', 'Sports Activity', 'Barangay Escort',
                'Community Event', 'Religious or Cultural Activity', 'Logistical Support'
            ];

            // Validate required fields that are NOT NULL in the DB
            $validated = $request->validate([
                'purpose' => ['required', 'string', \Illuminate\Validation\Rule::in($allowedPurposes)],
                'other_purpose' => 'nullable|string',
                'event_location' => 'required|string',
                'event_date' => 'required|date',
                'event_start' => 'required|string',   // will accept HH:MM or HH:MM:SS
                'event_end' => 'nullable|string',
                'expected_attendees' => 'nullable|integer|min:0',
                'fk_valid_id_type' => 'nullable|integer|min:0',
                'documents' => 'nullable',             // handled below
                'extra_fields' => 'nullable|array',
                'valid_id' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:10240',
            ]);

            // ensure expected_attendees and fk_valid_id_type have safe defaults
            $expected_attendees = $request->input('expected_attendees') !== null
                ? intval($request->input('expected_attendees'))
                : 0;

            $fk_valid_id_type = $request->input('fk_valid_id_type') !== null
                ? intval($request->input('fk_valid_id_type'))
                : 0;

            // compute event_end if missing (default +1 hour to event_start)
            $eventStart = $request->input('event_start');
            $eventEnd = $request->input('event_end');

            if (empty($eventEnd) && $request->filled('event_date') && !empty($eventStart)) {
                try {
                    $startDt = \Carbon\Carbon::parse($request->input('event_date') . ' ' . $eventStart);
                    $endDt = $startDt->copy()->addHour(); // default 1 hour
                    $eventEnd = $endDt->format('H:i:s');
                } catch (\Throwable $ex) {
                    // if parse fails, fallback to start + 1 hour raw string handling
                    $eventEnd = null;
                }
            }

            // Generate ticket number based on last ticket
            $last = \App\Models\EventAssistanceRequest::orderBy('event_assist_request_id', 'desc')->first();
            if ($last && preg_match('/EA-(\d+)/', ($last->event_assist_request_ticket ?? ''), $m)) {
                $next = str_pad(intval($m[1]) + 1, 3, '0', STR_PAD_LEFT);
            } else {
                $next = '001';
            }
            $ticket = 'EA-' . $next;

            // handle file uploads -> store paths in an array (will be json-encoded into longblob)
            $savedFiles = [];
            if ($request->hasFile('documents')) {
                $files = $request->file('documents');
                // normalize to array
                if (!is_array($files)) $files = [$files];
                foreach ($files as $f) {
                    if (!$f) continue;
                    // store under public disk; ensure storage:link exists
                    $filename = time() . '_' . preg_replace('/\s+/', '_', $f->getClientOriginalName());
                    $path = \Storage::putFileAs("public/event_assist/{$ticket}", $f, $filename);
                    if ($path) $savedFiles[] = $path;
                }
            }

           
            // handle valid_id file -> read raw bytes and keep as binary
            $validIdContent = null;
            if ($request->hasFile('valid_id')) {
                $vf = $request->file('valid_id');
                if ($vf && $vf->isValid()) {
                    // Use file_get_contents on the temporary file to get raw bytes
                    $validIdContent = file_get_contents($vf->getRealPath());
                    // If you also want to keep a link to the uploaded file in storage, optionally store it:
                    // $validIdFilename = time() . '_' . preg_replace('/\s+/', '_', $vf->getClientOriginalName());
                    // \Storage::putFileAs("public/event_assist/{$ticket}", $vf, $validIdFilename);
                }
            }


            $userId = $request->user()->user_id ?? $request->user()->id ?? auth()->id();

            $created = \App\Models\EventAssistanceRequest::create([
                'event_assist_request_ticket' => $ticket,
                'fk_user_id' => $userId,
                'fk_approver_id' => null,
                'event_date' => $request->input('event_date'),
                'event_start' => $eventStart,
                'event_end' => $eventEnd ?? $request->input('event_end') ?? '00:00:00',
                'expected_attendees' => $expected_attendees,
                'purpose' => $request->input('purpose'),
                'other_purpose' => $request->input('other_purpose') ?? null,
                'event_location' => $request->input('event_location'),
                'fk_valid_id_type' => 1,

                'valid_id_content' => $validIdContent !== null ? $validIdContent : (!empty($savedFiles) ? json_encode($savedFiles) : null),
                'status' => 'Pending',
                'admin_feedback' => null,
                'reviewed_at' => null,
                'created_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'ticket' => $ticket,
                'id' => $created->event_assist_request_id,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json(['message' => 'Validation failed', 'errors' => $ve->errors()], 422);
        } catch (\Throwable $ex) {
            \Log::error('Event Assistance store error: ' . $ex->getMessage() . "\n" . $ex->getTraceAsString());
            $msg = config('app.debug') ? $ex->getMessage() : 'Internal server error';
            return response()->json(['message' => $msg], 500);
        }
    }


    /**
     * List requests for approver / UI
     */
    public function index(Request $request)
    {
        // Eager load the request items (new model) and user credential
        // Note: if your EventAssistanceRequest model still defines the older relationship name 'details',
        // Eloquent will still expose it as $r->details — the mapping below uses a fallback to support both.
        $requests = EventAssistanceRequest::with(['requestItems', 'user.credential'])
            ->where('status', 'Pending')
            ->orderBy('event_date', 'desc')
            ->get();

        // Create a lookup of available item names to avoid N+1 queries later
        $availableItemsMap = EventAssistanceAvailableItem::pluck('item_name', 'event_assist_item_id')->toArray();

        $mapped = $requests->map(function ($r) use ($availableItemsMap) {
            $user = $r->user;
            $cred = $user?->credential;

            $eventDate = $r->event_date ? Carbon::parse($r->event_date)->format('F j, Y') : null;

            $eventTime = null;
            if ($r->event_start && $r->event_end) {
                // attempt to format times (assuming HH:MM or HH:MM:SS)
                try {
                    $start = Carbon::parse($r->event_start);
                    $end = Carbon::parse($r->event_end);
                    $eventTime = $start->format('g:i A') . ' - ' . $end->format('g:i A');
                } catch (\Throwable $ex) {
                    $eventTime = "{$r->event_start} - {$r->event_end}";
                }
            } elseif ($r->event_start) {
                try {
                    $start = Carbon::parse($r->event_start);
                    $eventTime = $start->format('g:i A');
                } catch (\Throwable $ex) {
                    $eventTime = $r->event_start;
                }
            }

            // prefer new relation name 'requestItems', fall back to old 'details' if present
            $itemsCollection = $r->requestItems ?? $r->details ?? collect();

            $assistanceDetails = null;
            if ($itemsCollection && $itemsCollection->count()) {
                $assistanceDetails = $itemsCollection->map(function ($d) use ($availableItemsMap) {
                    $parts = [];

                    // Resolve item name:
                    // new request item uses fk_event_assist_item_id; old detail may use fk_item_id
                    $fkItemId = $d->fk_event_assist_item_id ?? $d->fk_item_id ?? null;
                    $itemName = $fkItemId ? ($availableItemsMap[$fkItemId] ?? null) : null;

                    if (!empty($itemName)) {
                        $parts[] = $itemName;
                    } elseif (!empty($d->item)) {
                        $parts[] = $d->item;
                    } elseif (!empty($d->name)) {
                        $parts[] = $d->name;
                    }

                    if (!empty($d->description)) $parts[] = $d->description;
                    if (!empty($d->quantity)) $parts[] = 'x' . $d->quantity;

                    return trim(implode(' ', $parts));
                })->filter()->join(', ');
            }

            return [
                'id' => $r->event_assist_request_id,
                'referenceCode' => $r->event_assist_request_ticket ?? null,
                'name' => $user?->name ?? null,
                'profileImg' => null,
                'assistanceType' => $r->purpose ?? $r->event_location ?? null,
                'date' => $r->created_at ? Carbon::parse($r->created_at)->format('m/d/Y') : null,
                'dateObj' => $r->created_at ? Carbon::parse($r->created_at)->toDateTimeString() : ($r->event_date ?? null),
                'eventName' => $r->purpose ?? null,
                'eventDescription' => $r->other_purpose ?? null,
                'eventDate' => $eventDate,
                'eventTime' => $eventTime,
                'expectedAttendees' => $r->expected_attendees ?? null,
                'contact' => $cred?->contact_number ?? null,
                'venue' => $r->event_location ?? null,
                'assistanceDetails' => $assistanceDetails,
                'age' => $user?->birthdate ? Carbon::parse($user->birthdate)->age : null,
                'sex' => $user?->sex ?? null,
                'civilStatus' => $user?->civil_status ?? null,
                'address' => $user?->address ?? null,
                'status' => $r->status ?? null,
                'event_start' => $r->event_start,
                'event_end' => $r->event_end,
                'created_at' => $r->created_at,
                'hasValidId' => !empty($r->valid_id_content),
                'validIdUrl' => url("/approver/event-requests/{$r->event_assist_request_id}/valid-id"),
            ];
        });

        // Provide available items to the front-end. Map to the expected keys used by the UI:
        $items = EventAssistanceAvailableItem::orderBy('item_name')->get()->map(function ($i) {
            return [
                // original code returned ['item_id', 'item_name', 'category']
                'item_id' => $i->event_assist_item_id,
                'item_name' => $i->item_name,
                // available items don't have a category column in the supplied model — keep null for compatibility
                'category' => $i->available_quantity ?? null,
            ];
        });

        return Inertia::render('Admin/Approver/A_Event_Request', [
            'requests' => $mapped,
            'items' => $items,
        ]);
    }

    /**
     * Serve the valid_id_content stored in the DB (LONGBLOB) or fallback to stored paths.
     *
     * URL: GET /approver/event-requests/{id}/valid-id
     */
    public function validId($id)
    {
        $r = EventAssistanceRequest::findOrFail($id);

        // Nothing uploaded
        if (empty($r->valid_id_content)) {
            abort(404, 'No valid id found for this request.');
        }

        $content = $r->valid_id_content;

        // If DB contains JSON array of storage paths (old behavior), return the first storage file
        $maybePaths = null;
        if (is_string($content)) {
            $decoded = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded)) {
                $maybePaths = $decoded;
            }
        }

        if ($maybePaths && (!empty($maybePaths[0]))) {
            $path = $maybePaths[0];
            // storage path was saved with Storage::putFileAs("public/...", ...) so use Storage::exists()
            if (Storage::exists($path)) {
                // Storage::response will send correct headers and allow inline display for supported types
                return Storage::response($path);
            } else {
                abort(404, 'Stored file not found.');
            }
        }

        // Otherwise treat valid_id_content as raw binary (LONGBLOB)
        $binary = $content; // Eloquent returns string containing binary bytes

        // Attempt to detect mime type from binary
        $mime = 'application/octet-stream';
        try {
            if (function_exists('finfo_buffer')) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $detected = $finfo->buffer($binary);
                if ($detected) $mime = $detected;
            }
        } catch (\Throwable $ex) {
            // swallow and fallback to default
            \Log::warning('MIME detection failed for valid_id blob: ' . $ex->getMessage());
        }

        // create inline display for common displayable types (image/pdf); otherwise the browser will decide
        $fileName = 'valid_id_' . ($r->event_assist_request_ticket ?? $r->event_assist_request_id);

        return response($binary, 200)
            ->header('Content-Type', $mime)
            ->header('Content-Length', strlen($binary))
            ->header('Content-Disposition', 'inline; filename="' . $fileName . '"');
    }


    /**
     * Approve a request and optionally create detail rows (now uses RequestItem model)
     */
    public function approve(Request $request, $id)
    {
        $data = $request->validate([
            'assistanceType' => ['required', 'string'],
            'assistanceAmount' => ['nullable', 'string'], // Made nullable - defaults to null
            'releaseDate' => ['nullable', 'date'],
            'claimLocation' => ['nullable', 'string'],
            'contactPerson' => ['nullable', 'string'],
            'contactNumber' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'comment' => ['nullable', 'string'],
            'details' => ['nullable', 'array'], // Made nullable - defaults to null/empty
            // validation now uses the available items table and the fk_event_assist_item_id field
            'details.*.fk_event_assist_item_id' => ['required_with:details', 'integer', Rule::exists('event_assistance_available_items', 'event_assist_item_id')],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        DB::beginTransaction();
        try {
            $requestModel = EventAssistanceRequest::findOrFail($id);

            $requestModel->status = 'Approved';
            $requestModel->fk_approver_id = $request->user()->user_id ?? $request->user()->id ?? Auth::id();
            $requestModel->reviewed_at = now();
            $requestModel->admin_feedback = $data['comment'] ?? $requestModel->admin_feedback;
            $requestModel->save();

            if (!empty($data['details']) && is_array($data['details'])) {
                foreach ($data['details'] as $d) {
                    // create request-item records using the new model and column names
                    EventAssistanceRequestItem::create([
                        'fk_event_assist_request_id' => $requestModel->event_assist_request_id,
                        'fk_event_assist_item_id' => $d['fk_event_assist_item_id'],
                        'quantity' => $d['quantity'],
                    ]);
                }
            }

            DB::commit();
            return redirect()->back()->with('success', 'Request approved.');
        } catch (\Throwable $ex) {
            DB::rollBack();
            \Log::error('Approve exception: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'Failed to approve the request.');
        }
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate([
            'reason' => ['required', 'string']
        ]);

        try {
            $requestModel = EventAssistanceRequest::findOrFail($id);
            $requestModel->status = 'Rejected';
            $requestModel->fk_approver_id = $request->user()->user_id ?? $request->user()->id ?? Auth::id();
            $requestModel->reviewed_at = now();
            if (property_exists($requestModel, 'admin_feedback') || \Schema::hasColumn('event_assistance_requests', 'admin_feedback')) {
                $requestModel->admin_feedback = $data['reason'];
            }
            $requestModel->save();

            return redirect()->back()->with('success', 'Request rejected.');
        } catch (\Throwable $ex) {
            \Log::error('Reject exception: ' . $ex->getMessage());
            return redirect()->back()->with('error', 'Failed to reject the request.');
        }
    }

}
