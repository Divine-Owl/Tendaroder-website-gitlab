<?php

namespace App\Http\Controllers\Auth;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     *
     * The English companion of a failed field is resolved from the stable
     * rule keys the request remembered, so the copy survives a reworded
     * Indonesian message.
     */
    public function show(): View
    {
        return view('auth.register', [
            'english' => RegisterRequest::englishMessages(session(RegisterRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the account, sign it in and send it onward.
     *
     * The account is a Client, it is logged in immediately and lands on the
     * booking page — or on the destination the visitor asked for before
     * registering (concept/03-account-system.md).
     *
     * The account row and the audit row that records its creation commit
     * together or not at all: a live account whose creation was never
     * audited is exactly what the audit log exists to prevent. The sign-in
     * happens after the commit, so a failed audit write never leaves a
     * signed-in account behind.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = $request->createAccount();

            // Only non-secret account facts reach the payload: it is stored
            // verbatim, so no credential may ever be written to it.
            AuditLogger::record($user, 'daftar', 'akun', $user->id, null, [
                'nama' => $user->nama,
                'email' => $user->email,
                'telepon' => $user->telepon,
                'peran' => $user->role()->value,
                'status' => $user->accountStatus()->value,
            ]);

            return $user;
        });

        // `Auth::login()` regenerates the session id on its own, so the
        // session is protected against fixation without a second call.
        Auth::login($user);

        return redirect()->intended(route('booking'));
    }
}
