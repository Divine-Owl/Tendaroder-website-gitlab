<?php

namespace App\Http\Controllers\Auth;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\User;
use App\Services\SessionTerminator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Self-service profile settings for any authenticated account.
 *
 * An account may change its own display name, email, phone and password.
 * The role and every permission-bearing field are never accepted here:
 * a crafted payload cannot elevate access.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('auth.profile', [
            'account' => $user,
            'english' => UpdateProfileRequest::englishMessages(
                session(UpdateProfileRequest::FAILURE_KEYS, []),
            ),
            'status' => session('profile_status'),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $actor = $user;
        $passwordChanged = filled($request->input('password'));

        DB::transaction(function () use ($request, $user, $actor, $passwordChanged): void {
            $before = [
                'nama' => $user->nama,
                'email' => $user->email,
                'telepon' => $user->telepon,
            ];

            $user->nama = (string) $request->input('nama');
            $user->email = (string) $request->input('email');
            $user->telepon = (string) $request->input('telepon');

            if ($passwordChanged) {
                // The model casts `password` to `hashed`.
                $user->password = (string) $request->input('password');
            }

            $user->save();

            $after = [
                'nama' => $user->nama,
                'email' => $user->email,
                'telepon' => $user->telepon,
            ];

            if ($passwordChanged) {
                $after['kata_sandi'] = 'diganti';
            }

            // Only changed facts (and a password-changed marker) are audited;
            // the password itself is never logged.
            if ($before !== $after) {
                AuditLogger::record($actor, 'ubah', 'akun', $user->id, $before, $after);
            }
        });

        if ($passwordChanged) {
            // End other sessions but keep the current one signed in.
            SessionTerminator::terminateOtherSessions($user, $request->session()->getId());
            Auth::login($user);
        }

        return redirect()->route('profile.edit')->with('profile_status', 'saved');
    }
}
