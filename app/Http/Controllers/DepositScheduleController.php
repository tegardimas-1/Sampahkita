<?php

namespace App\Http\Controllers;

use App\Models\DepositSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepositScheduleController extends Controller
{
    public function index(Request $request): View
    {
        return view('deposits.schedules', [
            'schedules' => $request->user()->depositSchedules()->latest('scheduled_date')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $request->user()->depositSchedules()->create($validated);

        return back()->with('status', 'Jadwal setoran berhasil ditambahkan.');
    }

    public function cancel(Request $request, DepositSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 403);
        abort_if($schedule->status === 'completed', 409);

        $schedule->update(['status' => 'cancelled']);

        return back()->with('status', 'Jadwal setoran dibatalkan.');
    }
}
