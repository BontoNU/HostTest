<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DocumentRequest;
use App\Models\EventAssistanceRequest;
use App\Models\Payment;
use Inertia\Inertia;

class NotificationRequestController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        if (! $userId) {
            abort(403, 'Unauthorized');
        }

        // Document requests for the authenticated user (eager load related models used by accessors)
        $documentRequests = DocumentRequest::with(['documentType', 'user', 'userCredential'])
            ->where('fk_user_id', $userId)
            ->orderByDesc('doc_request_id')
            ->get();

        // Event assistance requests for the authenticated user
        // Select the exact columns that exist in the event_assistance_requests table
        $eventAssistanceRequests = EventAssistanceRequest::with(['user', 'approver', 'details'])
            ->select([
                'event_assist_request_id',
                'event_assist_request_ticket',
                'fk_user_id',
                'fk_approver_id',
                'event_date',
                'event_start',
                'event_end',
                'expected_attendees',
                'purpose',
                'other_purpose',
                'event_location',
                'fk_valid_id_type',
                'valid_id_content',
                'status',
                'admin_feedback',
                'reviewed_at',
                'created_at',
            ])
            ->where('fk_user_id', $userId)
            ->orderByDesc('event_assist_request_id')
            ->get();

        // Payments related to the user's document requests (or payments created by the user)
        $docRequestIds = $documentRequests->pluck('doc_request_id')->filter()->values()->all();
        if (! is_array($docRequestIds)) {
            $docRequestIds = [];
        }

        // eager load treasurer and documentRequest to avoid N+1 when using accessors
        $payments = Payment::with(['treasurer', 'documentRequest'])
            ->where('fk_user_id', $userId)
            ->orWhereIn('fk_doc_request_id', $docRequestIds ?: [])
            ->orderByDesc('payment_id')
            ->get();

        //
        // Helper: recursively sanitize data so all strings are valid UTF-8
        //
        $sanitizeForJson = function ($value) use (&$sanitizeForJson) {
            // arrays / collections
            if (is_array($value)) {
                $out = [];
                foreach ($value as $k => $v) {
                    $out[$k] = $sanitizeForJson($v);
                }
                return $out;
            }

            // objects -> convert to array then sanitize
            if (is_object($value)) {
                // some objects might be DateTime objects, keep them as string
                if (method_exists($value, 'format')) {
                    return (string) $value;
                }
                // otherwise cast to array and sanitize each property
                return $sanitizeForJson((array) $value);
            }

            // strings -> ensure valid UTF-8
            if (is_string($value)) {
                // if already valid UTF-8, return as-is
                if (mb_check_encoding($value, 'UTF-8')) {
                    return $value;
                }

                // try converting from common legacy encodings
                // try Windows-1252 (common), then ISO-8859-1, then fallback via iconv ignore invalid bytes
                $tryEncodings = ['Windows-1252', 'ISO-8859-1', 'CP1252'];
                foreach ($tryEncodings as $enc) {
                    $converted = @mb_convert_encoding($value, 'UTF-8', $enc);
                    if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) {
                        return $converted;
                    }
                }

                // final fallback: strip invalid bytes
                $stripped = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
                if ($stripped !== false) return $stripped;

                // last resort: return the original but forced to UTF-8 replacement characters
                return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            }

            // other scalar types left as-is
            return $value;
        };

        // Convert Eloquent collections/models to arrays and sanitize recursively
        $documentRequestsArray = $documentRequests->map(function ($m) {
            // use toArray() to include relations/accessors
            return $m->toArray();
        })->all();

        $eventAssistanceRequestsArray = $eventAssistanceRequests->map(function ($m) {
            return $m->toArray();
        })->all();

        $paymentsArray = $payments->map(function ($m) {
            return $m->toArray();
        })->all();

        // sanitize all arrays (this will walk nested relations too)
        $sanitizedDocuments = $sanitizeForJson($documentRequestsArray);
        $sanitizedEvents = $sanitizeForJson($eventAssistanceRequestsArray);
        $sanitizedPayments = $sanitizeForJson($paymentsArray);

        return Inertia::render('User/Resident/R_Notification_Request', [
            // keep both snake_case and camelCase keys for backward compatibility if frontend expects either
            'document_requests' => $sanitizedDocuments,
            'documentRequests' => $sanitizedDocuments,
            'event_assistance_requests' => $sanitizedEvents,
            'eventAssistanceRequests' => $sanitizedEvents,
            'payments' => $sanitizedPayments,
            'auth' => ['user' => auth()->user() ? $sanitizeForJson(auth()->user()->toArray()) : null],
        ]);
    }

    public function OfficialReq()
    {
        $userId = auth()->id();
        if (! $userId) {
            abort(403, 'Unauthorized');
        }

        // Document requests for the authenticated user
        $documentRequests = DocumentRequest::with(['documentType', 'user', 'userCredential'])
            ->where('fk_user_id', $userId)
            ->orderByDesc('doc_request_id')
            ->get();

        // Event assistance requests for the authenticated user
        // corrected ordering column name (event_assist_request_id) and eager loads
        $eventAssistanceRequests = EventAssistanceRequest::with(['user', 'approver', 'details'])
            ->where('fk_user_id', $userId)
            ->orderByDesc('event_assist_request_id')
            ->get();

        return Inertia::render('User/Resident/E_Notification_Request', [
            'document_requests' => $documentRequests,
            'documentRequests'  => $documentRequests,
            'event_assistance_requests' => $eventAssistanceRequests,
            'eventAssistanceRequests' => $eventAssistanceRequests,
            'auth' => ['user' => auth()->user()],
        ]);
    }
}
