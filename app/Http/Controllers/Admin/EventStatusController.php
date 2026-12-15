<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeEventStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;

/**
 * Смена статуса мероприятия — только администратор (п. 7.5).
 * Допустимые переходы и условия проверяет EventStatusService.
 */
class EventStatusController extends Controller
{
    public function changeStatus(
        ChangeEventStatusRequest $request,
        Event $event,
        EventStatusService $service,
    ): RedirectResponse {
        $this->authorize('changeStatus', Event::class);

        $to = EventStatus::from($request->validated('status'));

        $service->changeStatus(
            $event,
            $to,
            $request->user(),
            comment: $request->validated('comment'),
            cancelReason: $request->validated('cancel_reason'),
        );

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.event_status_changed', ['status' => $to->label()]));
    }
}
