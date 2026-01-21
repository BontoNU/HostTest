<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\DocumentRequest;
use App\Models\PaymentMethod;
use App\Models\DocumentType; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * Store a simulated payment (called by the frontend when QR "scanned")
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'fk_doc_request_id' => 'required|integer',
            'fk_user_id' => 'nullable|integer',
            'request_reference_ticket' => 'nullable|string',
            'paid_amount' => 'nullable|numeric',
            'fk_pay_method_id' => 'nullable|integer',
            'gateway' => 'nullable|string',
            'client_note' => 'nullable|string',
            'create_receipt' => 'nullable|boolean',
            'onsite' => 'nullable|boolean',
            'transaction_ref' => 'nullable|string', // optional client-provided transaction ref
            'evidence' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120', // optional file up to 5MB
        ]);

        $docReq = DocumentRequest::find($data['fk_doc_request_id']);
        if (! $docReq) {
            return redirect()
                ->back()
                ->with('error', 'Document request not found');
        }

        // prefer paid_amount (client) otherwise fallback to processing_fee on the document request
        $amount = isset($data['paid_amount']) && $data['paid_amount'] !== null
            ? (float)$data['paid_amount']
            : $docReq->processing_fee;

        if ($amount === null) {
            return redirect()
                ->back()
                ->with('error', 'No processing fee available for this request');
        }

        $isOnsite = $request->boolean('onsite');

        $payMethodId = null;
        $transactionRef = null;

        if ($isOnsite) {
            $pm = PaymentMethod::whereRaw('LOWER(pay_method_name) LIKE ?', ['%onsite%'])->first();
            if (! $pm) {
                $pm = PaymentMethod::create(['pay_method_name' => 'Onsite']);
            }
            $payMethodId = $pm->pay_method_id;
            $transactionRef = null;
        } else {
            $payMethodId = $data['fk_pay_method_id'] ?? null;

            if (empty($payMethodId) && !empty($data['gateway'])) {
                $gatewayName = trim($data['gateway']);
                $pm = PaymentMethod::whereRaw('LOWER(pay_method_name) = ?', [strtolower($gatewayName)])->first();
                if (! $pm) {
                    $pm = PaymentMethod::where('pay_method_name', 'LIKE', '%' . $gatewayName . '%')->first();
                }
                if ($pm) {
                    $payMethodId = $pm->pay_method_id;
                } else {
                    $pm = PaymentMethod::create(['pay_method_name' => $gatewayName]);
                    $payMethodId = $pm->pay_method_id;
                }
            }

            if (empty($payMethodId)) {
                $defaultName = 'Manual';
                $pm = PaymentMethod::whereRaw('LOWER(pay_method_name) = ?', [strtolower($defaultName)])->first();
                if (! $pm) {
                    $pm = PaymentMethod::create(['pay_method_name' => $defaultName]);
                }
                $payMethodId = $pm->pay_method_id;
            }

            $transactionRef = !empty($data['transaction_ref'])
                ? $data['transaction_ref']
                : 'SIM-' . strtoupper(Str::random(8)) . '-' . time();
        }

        try {
            $result = DB::transaction(function () use ($docReq, $amount, $payMethodId, $transactionRef, $data, $isOnsite, $request) {

                $receiptContent = null;
                if ($request->hasFile('evidence') && $request->file('evidence')->isValid()) {
                    $file = $request->file('evidence');
                    $path = $file->store('payments', 'public');
                    // store a public URL into the receipt_content column
                    $receiptContent = Storage::url($path);
                }

                $payment = Payment::create([
                    'fk_doc_request_id' => $docReq->doc_request_id,
                    'fk_user_id' => Auth::id() ?? ($data['fk_user_id'] ?? null),
                    'request_reference_ticket' => $data['request_reference_ticket'] ?? $docReq->doc_request_ticket ?? null,
                    'paid_amount' => $amount,
                    'fk_pay_method_id' => $payMethodId,
                    'transaction_ref' => $isOnsite ? null : $transactionRef,
                    // model's fillable includes receipt_content
                    'receipt_content' => $receiptContent,
                    'status' => 'PENDING',
                    'fk_treasurer_id' => null,
                    'paid_at' => null,
                    'handled_at' => null,
                ]);

                return ['payment' => $payment];
            });

            $paymentMethods = PaymentMethod::all(['pay_method_id', 'pay_method_name']);

            // Return an Inertia-friendly redirect with flash data instead of JSON
            return redirect()
                ->back()
                ->with('success', 'Payment record created')
                ->with('payment', $result['payment'])
                ->with('payment_methods', $paymentMethods);
        } catch (\Throwable $e) {
            \Log::error('Payment creation failed: ' . $e->getMessage());
            return redirect()
                ->back()
                ->with('error', 'Failed to create payment');
        }
    }

    /**
     * Index - fetch payments for the Treasurer view
     */
    public function index(Request $request)
    {
        // Load payments and eager load relations we need
        $payments = Payment::with([
            'paymentMethod',
            'user.credential',
            'documentRequest.documentType'
        ])
        ->where('status', 'PENDING')
        ->orderBy('paid_at', 'desc')
        ->get();

        // Map into the shape expected by the frontend
        $mapped = $payments->map(function ($p) {
            // Requestor name
            $requestor = $p->user?->name
                ?? trim(($p->user?->first_name ?? '') . ' ' . ($p->user?->last_name ?? ''))
                ?? 'Unknown User';

            // Document
            $document = $p->documentRequest->doc_request_ticket
                ?? $p->reference_ticket
                ?? 'N/A';

            // Document type
            $documentTypeName = null;
            if (!empty($p->documentRequest?->documentType?->document_name)) {
                $documentTypeName = $p->documentRequest->documentType->document_name;
            } else {
                $documentTypeName = $p->documentRequest->document_type
                    ?? $p->documentRequest->doc_type
                    ?? $p->documentRequest->request_type
                    ?? 'N/A';
            }

            // Amount
            $amount = (float) ($p->paid_amount ?? $p->amount ?? 0.0);

            // Date to display & ISO
            $dateObj = $p->paid_at ?? $p->created_at ?? $p->handled_at ?? null;
            if ($dateObj instanceof \DateTime || $dateObj instanceof Carbon) {
                $dateDisplay = $dateObj->format('m/d/Y');
                $dateIso = $dateObj->toDateTimeString();
            } else {
                $dateDisplay = now()->format('m/d/Y');
                $dateIso = now()->toDateTimeString();
            }

            // Payment method name normalization
            $rawMethod = trim($p->paymentMethod?->pay_method_name ?? '');
            $upper = strtoupper($rawMethod);
            if (str_contains($upper, 'GCASH')) {
                $payMethodName = 'GCASH';
            } elseif (str_contains($upper, 'MAYA')) {
                $payMethodName = 'MAYA';
            } elseif (str_contains($upper, 'CASH')) {
                $payMethodName = 'CASH';
            } elseif (str_contains($upper, 'ONSITE') || str_contains($upper, 'ON-SITE') || str_contains($upper, 'ON SITE')) {
                $payMethodName = 'ONSITE';
            } else {
                $payMethodName = $upper !== '' ? $upper : 'ONSITE';
            }

            // Contact
            $contact = $p->user?->credential?->contact_number
                ?? $p->user?->contact_number
                ?? 'N/A';

            // Address
            $address = $p->user?->address
                ?? $p->documentRequest->address
                ?? 'N/A';

            // Transaction id
            $transactionId = $p->transaction_ref
                ?? ($p->gateway_response['transaction_id'] ?? null)
                ?? 'N/A';

            // Payment time (friendly)
            $paymentTime = $p->paid_at?->format('m/d/Y h:i A')
                ?? ($p->gateway_response['timestamp'] ?? null)
                ?? 'N/A';

            // ====== Receipt image URL handling (important fix) ======
            // We store a URL into receipt_content (Storage::url($path)) in your store() method.
            // Handle several possibilities:
            //  - receipt_content already contains a URL (absolute or beginning with '/storage')
            //  - receipt_content contains a relative path -> build asset('storage/...') for it
            //  - older column/field 'receipt_path' (if you used that before) -> also convert to asset(...)
            $receiptImage = null;

            // priority: receipt_content (exists and non-empty)
            if (!empty($p->receipt_content)) {
                // if it looks like a full URL use as-is
                if (Str::startsWith($p->receipt_content, ['http://', 'https://', '/'])) {
                    $receiptImage = $p->receipt_content;
                } else {
                    // assume it's a storage path (e.g. payments/xyz.jpg)
                    $receiptImage = asset('storage/' . ltrim($p->receipt_content, '/'));
                }
            } elseif (!empty($p->receipt_path)) {
                // fallback for older field names
                $receiptImage = asset('storage/' . ltrim($p->receipt_path, '/'));
            } else {
                $receiptImage = null;
            }

            return [
                'id' => $p->payment_id,
                'requestor' => $requestor,
                'document' => $document,
                'documentType' => $documentTypeName,
                'amount' => $amount,
                'date' => $dateDisplay,
                'date_iso' => $dateIso,
                'paymentMethod' => $payMethodName,
                'contact' => $contact,
                'address' => $address,
                'transactionId' => $transactionId,
                'paymentTime' => $paymentTime,
                'receiptImage' => $receiptImage,
            ];
        });

        $paymentMethods = PaymentMethod::all(['pay_method_id', 'pay_method_name']);

        return Inertia::render('Admin/Treasurer/T_View_Payment', [
            'payments' => $mapped->values(),
            'payment_methods' => $paymentMethods,
        ]);
    }


    public function updateStatus(Request $request, $paymentId)
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(['APPROVED', 'REJECTED', 'approved', 'rejected', 'Approved', 'Rejected'])],
            'notes' => 'nullable|string',
        ]);

        // Normalize status to uppercase
        $status = strtoupper($data['status']);

        try {
            $payment = Payment::where('payment_id', $paymentId)->firstOrFail();

            // Only allow changes if current status is PENDING (optional protective check)
            // Remove or adjust this check if you want to allow re-handling
            if (strtoupper($payment->status) !== 'PENDING') {
                return response()->json([
                    'message' => 'Payment is not in a pending state.',
                    'status' => $payment->status,
                ], 422);
            }

            // Set common fields
            $payment->status = $status;
            $payment->fk_treasurer_id = Auth::id() ?? $payment->fk_treasurer_id;
            $payment->handled_at = now();

            if ($status === 'APPROVED') {
                // mark as paid
                $payment->paid_at = now();
            } elseif ($status === 'REJECTED') {
                // ensure paid_at is null when rejected (optional)
                $payment->paid_at = null;
            }

            $payment->save();

            return redirect()
                ->back()
                ->with('success', 'Payment status updated.')
                ->with('payment_id', $payment->payment_id)
                ->with('status', $payment->status);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()
                ->back()
                ->with('error', 'Payment not found');
        } catch (\Throwable $e) {
            \Log::error('Failed to update payment status: ' . $e->getMessage());
            return redirect()
                ->back()
                ->with('error', 'Failed to update payment status');
        }
    }
}
