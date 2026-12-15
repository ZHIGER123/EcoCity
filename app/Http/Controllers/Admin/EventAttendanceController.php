<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Отметка присутствия участников завершённого мероприятия (п. 8.6).
 */
class EventAttendanceController extends Controller
{
    public function store(Request $request, Event $event, AttendanceService $service): RedirectResponse
    {
        $this->authorize('markAttendance', Event::class);

        $validated = $request->validate([
            'present' => ['nullable', 'array'],
            'present.*' => ['integer'],
        ]);

        $service->mark($event, $validated['present'] ?? [], $request->user());

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.attendance_saved'));
    }
}
