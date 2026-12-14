<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\VolunteerApplication;
use App\Services\ApplicationProcessedException;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerApplicationController extends Controller
{
    /** Список заявок: фильтр статуса, поиск, пагинация 15, по умолчанию «на рассмотрении», старые первыми (п. 5.4). */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $applications = VolunteerApplication::query()
            ->when(in_array($status, VolunteerApplicationStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($status === null, fn ($q) => $q->where('status', VolunteerApplicationStatus::Pending->value))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = str_replace(['%', '_'], ['\%', '\_'], trim((string) $request->query('search')));
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
            })
            ->oldestFirst()
            ->paginate(15)
            ->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'statuses' => VolunteerApplicationStatus::cases(),
            'currentStatus' => $status,
            'search' => (string) $request->query('search', ''),
        ]);
    }

    /** Одобрение: пользователь с временным паролем, письмо, автозаявка в команду (п. 5.4). */
    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $this->authorize('administer', User::class);

        try {
            $warnings = $service->approve($application);
        } catch (ApplicationProcessedException $e) {
            return redirect()->route('admin.applications.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.applications.index')
            ->with('success', __('messages.application_approved'))
            ->with('warnings', $warnings);
    }

    /** Отклонение с причиной не менее 10 символов и письмом заявителю (п. 5.4). */
    public function reject(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $this->authorize('administer', User::class);

        $validated = $request->validateWithBag('reject', [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $service->reject($application, $validated['reason']);
        } catch (ApplicationProcessedException $e) {
            return redirect()->route('admin.applications.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.applications.index')->with('success', __('messages.application_rejected'));
    }
}
