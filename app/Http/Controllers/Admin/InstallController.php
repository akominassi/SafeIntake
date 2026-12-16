<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SetupCode;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * First-run screen: the organisation chooses its own administrator password
 * in the browser. Only available while no account exists.
 */
class InstallController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (User::exists()) {
            return redirect()->to(localized_route('admin.login'));
        }

        SetupCode::ensureExists();

        return view('admin.install', ['codePath' => SetupCode::DISPLAY_PATH]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::exists()) {
            return redirect()->to(localized_route('admin.login'));
        }

        $data = $request->validate([
            'setup_code' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (! SetupCode::matches($value)) {
                    $fail(__('ui.install.bad_code'));
                }
            }],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['bail', 'required', 'string', 'min:12', 'max:255', 'confirmed'],
        ], [
            'setup_code.*' => __('ui.install.bad_code'),
            'email.*' => __('ui.install.bad_email'),
            'password.confirmed' => __('ui.install.password_mismatch'),
            'password.*' => __('ui.install.password_length'),
        ]);

        $user = User::create([
            'name' => config('safeintake.admin.name'),
            'email' => $data['email'],
            'password' => $data['password'], // hashed with Argon2id by the model
        ]);
        SetupCode::forget();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(localized_route('admin.setup'))->with('status', __('ui.install.done'));
    }
}
