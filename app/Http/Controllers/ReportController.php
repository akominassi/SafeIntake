<?php

namespace App\Http\Controllers;

use App\Models\OrganizationSetting;
use App\Models\Report;
use App\Support\TrackingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** The only fields the server accepts. Anything else is refused, never stored. */
    private const ALLOWED_KEYS = ['wrapped_key', 'key_fingerprint', 'payload', 'attachment'];

    private const WRAPPED_KEY_BYTES = 512;   // RSA-4096 ciphertext

    private const IV_BYTES = 12;             // AES-GCM nonce

    private const GCM_TAG_BYTES = 16;

    public function create(): View
    {
        $org = OrganizationSetting::current();

        return view('public.report', [
            'org' => $org,
            'categories' => array_keys(__('ui.categories')),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $org = OrganizationSetting::current();
        abort_unless($org->hasKey(), 503);

        $input = $request->json()->all();

        $unexpected = array_diff(array_keys($input), self::ALLOWED_KEYS);
        if ($unexpected !== []) {
            throw ValidationException::withMessages(['payload' => 'Unexpected fields: only ciphertext is accepted.']);
        }

        $request->validate([
            'wrapped_key' => ['required', 'string'],
            'key_fingerprint' => ['required', 'string', 'size:39'],
            'payload' => ['required', 'array:iv,ciphertext'],
            'payload.iv' => ['required', 'string'],
            'payload.ciphertext' => ['required', 'string', 'max:'.config('safeintake.max_payload_chars')],
            'attachment' => ['nullable', 'array:iv,ciphertext'],
            'attachment.iv' => ['required_with:attachment', 'string'],
            'attachment.ciphertext' => ['required_with:attachment', 'string'],
        ]);

        $wrappedKey = $this->base64Bytes($input['wrapped_key'], 'wrapped_key');
        if (strlen($wrappedKey) !== self::WRAPPED_KEY_BYTES) {
            throw ValidationException::withMessages(['wrapped_key' => 'Invalid key envelope.']);
        }
        $this->expectIv($input['payload']['iv'], 'payload.iv');
        $payloadBytes = $this->base64Bytes($input['payload']['ciphertext'], 'payload.ciphertext');

        $attachmentBytes = null;
        if (! empty($input['attachment'])) {
            $this->expectIv($input['attachment']['iv'], 'attachment.iv');
            $attachmentBytes = $this->base64Bytes($input['attachment']['ciphertext'], 'attachment.ciphertext');
            if (strlen($attachmentBytes) > config('safeintake.max_attachment_bytes') + self::GCM_TAG_BYTES) {
                throw ValidationException::withMessages(['attachment' => 'Attachment too large.']);
            }
        }

        // The form was encrypted for a key that is no longer the active one.
        if (! hash_equals($org->key_fingerprint, $input['key_fingerprint'])) {
            return response()->json(['message' => 'The organisation key has changed. Reload the page.'], 409);
        }

        $code = TrackingCode::generate();
        while (Report::where('lookup_id', TrackingCode::lookupId($code))->exists()) {
            $code = TrackingCode::generate();
        }

        $report = DB::transaction(function () use ($input, $code, $org, $attachmentBytes, $payloadBytes) {
            $report = Report::create([
                'lookup_id' => TrackingCode::lookupId($code),
                'code_hash' => TrackingCode::hash($code),
                'status' => 'received',
                'key_fingerprint' => $org->key_fingerprint,
                'wrapped_key' => $input['wrapped_key'],
                'payload_iv' => $input['payload']['iv'],
                'payload_ciphertext' => base64_encode($payloadBytes),
                'attachment_iv' => $attachmentBytes !== null ? $input['attachment']['iv'] : null,
                'attachment_size' => $attachmentBytes !== null ? strlen($attachmentBytes) : null,
                'received_on' => now()->toDateString(),
            ]);

            if ($attachmentBytes !== null) {
                Storage::disk('local')->put($report->attachmentPath(), $attachmentBytes);
            }

            return $report;
        });

        unset($report);

        return response()->json(['tracking_code' => TrackingCode::format($code)], 201);
    }

    private function base64Bytes(mixed $value, string $field): string
    {
        $bytes = is_string($value) ? base64_decode($value, true) : false;
        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages([$field => 'Must be base64-encoded ciphertext.']);
        }

        return $bytes;
    }

    private function expectIv(mixed $value, string $field): void
    {
        if (strlen($this->base64Bytes($value, $field)) !== self::IV_BYTES) {
            throw ValidationException::withMessages([$field => 'Invalid nonce.']);
        }
    }
}
