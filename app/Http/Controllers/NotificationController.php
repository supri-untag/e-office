<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['id' => ['nullable', 'uuid']]);
        $query = $request->user()->unreadNotifications();
        if (! empty($data['id'])) {
            $query->where('id', $data['id']);
        }
        $query->update(['read_at' => now()]);

        return back();
    }
}
