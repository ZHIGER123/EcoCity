<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Services\EventAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Создание и редактирование мероприятий — только администратор (п. 7.6).
 */
class EventController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('admin.events.form', [
            'event' => null,
            'directions' => ActivityDirection::orderBy('name')->get(),
        ]);
    }

    public function store(StoreEventRequest $request, EventAdminService $service): RedirectResponse
    {
        $this->authorize('create', Event::class);

        $event = $service->create($request, $request->user());

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('messages.event_created'));
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('admin.events.form', [
            'event' => $event,
            'directions' => ActivityDirection::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event, EventAdminService $service): RedirectResponse
    {
        $this->authorize('update', $event);

        $event = $service->update($event, $request, $request->user());

        return redirect()
            ->route('events.edit', $event)
            ->with('success', __('messages.event_updated'));
    }

    public function destroy(Event $event, EventAdminService $service): RedirectResponse
    {
        $this->authorize('delete', $event);

        $service->delete($event, request()->user());

        return redirect()
            ->route('events.index')
            ->with('success', __('messages.event_deleted'));
    }
}
