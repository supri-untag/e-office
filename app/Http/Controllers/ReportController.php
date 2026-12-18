<?php

namespace App\Http\Controllers;

use App\Models\LetterRegistration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('reports.view_unit') && $user->unit_id, 403);
        $data = $request->validate(['year' => ['nullable', 'integer', 'between:2000,2200']]);
        $year = (int) ($data['year'] ?? now('Asia/Jakarta')->year);
        $query = LetterRegistration::where('unit_id', $user->unit_id)->where('year', $year);
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->utc();
            $end = $start->copy()->timezone('Asia/Jakarta')->addMonth()->utc();
            $period = (clone $query)->where('received_at', '>=', $start)->where('received_at', '<', $end);
            $months[] = ['month' => $month, 'registered' => (clone $period)->count(), 'distributed' => (clone $period)->whereHas('letter.recipients')->count()];
        }

        return Inertia::render('Reports', ['year' => $year, 'months' => $months, 'total' => (clone $query)->count(), 'pending' => (clone $query)->whereDoesntHave('letter.recipients')->count()]);
    }
}
