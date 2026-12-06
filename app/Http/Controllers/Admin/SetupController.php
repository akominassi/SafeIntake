<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationSetting;
use App\Models\Report;
use App\Support\PublicKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function show(): View
    {
        return view('admin.setup', [
            'org' => OrganizationSetting::current(),
            'reportCount' => Report::count(),
        ]);
    }

    public function updateName(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $org = OrganizationSetting::current();
        $org->fill($data)->save();

        return redirect()->route('admin.setup')->with('status', __('ui.setup.name_saved'));
    }

    /**
     * Receives ONLY the public key. The key pair was generated in the
     * administrator's browser and the private key was downloaded there.
     */
    public function storeKey(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_key' => ['required', 'string', 'max:2000'],
            'replace' => ['sometimes', 'boolean'],
        ]);

        $der = PublicKey::decode($data['public_key']);
        if ($der === null || ! PublicKey::isRsa4096($der)) {
            return response()->json(['message' => __('ui.setup.invalid_key')], 422);
        }

        $org = OrganizationSetting::current();
        if ($org->hasKey() && ! ($data['replace'] ?? false)) {
            return response()->json(['message' => __('ui.setup.confirm_replace')], 409);
        }

        $org->fill([
            'public_key' => $data['public_key'],
            'key_fingerprint' => PublicKey::fingerprint($der),
            'key_created_on' => now()->toDateString(),
        ])->save();

        return response()->json(['fingerprint' => $org->key_fingerprint]);
    }
}
