<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationSetting;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The server hands out ciphertext only. Decryption happens in the
 * administrator's browser with the private key file they load there.
 */
class ReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports', [
            'org' => OrganizationSetting::current(),
            'reports' => Report::orderByDesc('received_on')->orderBy('id')->get(),
        ]);
    }

    public function payload(Report $report): JsonResponse
    {
        return response()->json([
            'wrapped_key' => $report->wrapped_key,
            'key_fingerprint' => $report->key_fingerprint,
            'payload' => ['iv' => $report->payload_iv, 'ciphertext' => $report->payload_ciphertext],
            'has_attachment' => $report->hasAttachment(),
        ]);
    }

    public function attachment(Report $report): JsonResponse
    {
        abort_unless($report->hasAttachment(), 404);

        $bytes = Storage::disk('local')->get($report->attachmentPath());
        abort_if($bytes === null, 404);

        return response()->json([
            'iv' => $report->attachment_iv,
            'ciphertext' => base64_encode($bytes),
        ]);
    }

    public function updateStatus(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Report::STATUSES)]]);

        $report->update([
            'status' => $data['status'],
            'status_changed_on' => now()->toDateString(),
        ]);

        return response()->json(['status' => $report->status]);
    }

    public function destroy(Report $report): JsonResponse
    {
        $report->deleteAttachment();
        $report->delete();

        return response()->json(['deleted' => true]);
    }
}
