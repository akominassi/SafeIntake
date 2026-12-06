<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Support\TrackingCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function show(): View
    {
        return view('public.track');
    }

    /** POST, so the code never appears in a URL, history or log. */
    public function check(Request $request): View
    {
        $code = TrackingCode::normalize((string) $request->input('code', ''));

        if (! TrackingCode::isWellFormed($code)) {
            return view('public.track', ['error' => 'invalid']);
        }

        $report = Report::where('lookup_id', TrackingCode::lookupId($code))->first();

        if (! TrackingCode::verify($code, $report?->code_hash)) {
            return view('public.track', ['error' => 'not_found']);
        }

        return view('public.track', [
            'status' => $report->status,
            'receivedOn' => $report->received_on,
        ]);
    }
}
