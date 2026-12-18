<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Profile');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'current_password' => ['required_with:password', 'current_password'], 'password' => ['nullable', 'confirmed', Password::min(12)->letters()->numbers()]]);
        $request->user()->fill(['name' => $data['name']]);
        if (! empty($data['password'])) {
            $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)]);
            DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->user()->save();

        return back()->with('success', 'Profil diperbarui.');
    }
}
