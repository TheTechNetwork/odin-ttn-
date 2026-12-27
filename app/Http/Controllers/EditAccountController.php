<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EditAccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('edit-account', ['entry' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user)],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);

        if (filled($data['new_password'] ?? null)) {
            $user->password = Hash::make($data['new_password']);
        }

        $user->save();

        return redirect()->route('account.edit')->with('flash', 'Profile updated');
    }
}
