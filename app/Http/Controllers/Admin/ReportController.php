<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceMark;
use App\Models\Event;
use App\Services\ReportService;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Отчёты и экспорт (п. 10, модуль G) — только администратор.
 * Период задаётся GET-параметрами from/to (дата), как в журнале аудита.
 */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$from, $to] = $this->period($request);

        return view('admin.reports.index', [
            'summary' => $reports->summaryByDirection($from, $to),
            'top' => $reports->topVolunteers($from, $to, (int) config('ecocity.reports_top_count', 10)),
            'filters' => ['from' => $from ?? '', 'to' => $to ?? ''],
            'statuses' => collect(EventStatus::cases())
                ->mapWithKeys(fn (EventStatus $status): array => [$status->value => $status->label()]),
        ]);
    }

    public function event(Event $event, ReportService $reports): View
    {
        return view('admin.reports.event', [
            'event' => $event,
            'report' => $reports->eventReport($event),
        ]);
    }

    /**
     * Экспорт отчёта по мероприятию в CSV (п. 10, требования CSV — п. 5.5):
     * UTF-8 с BOM, разделитель «;», русские заголовки, потоковая выдача.
     */
    public function eventCsv(Event $event, ReportService $reports): StreamedResponse
    {
        $report = $reports->eventReport($event);

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');

            // BOM для корректного открытия в Microsoft Excel.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Команда', 'Участник', 'Телефон', 'Email', 'Присутствовал'], ';');

            foreach ($report->registrations as $registration) {
                foreach ($registration->participants as $participant) {
                    fputcsv($out, [
                        $registration->team?->name ?? '',
                        $participant->user?->name ?? '',
                        Phone::format($participant->user?->phone),
                        $participant->user?->email ?? '',
                        $this->presenceLabel($participant->attendanceMark),
                    ], ';');
                }
            }

            // Итоговые показатели — в конце файла (п. 10).
            fputcsv($out, [], ';');
            fputcsv($out, ['Итого участников снимка', $report->snapshot_total], ';');
            fputcsv($out, ['Присутствовали', $report->present], ';');
            fputcsv($out, ['Отсутствовали', $report->absent], ';');
            fputcsv($out, ['Без отметки', $report->unmarked], ';');
            fputcsv($out, ['Заполняемость', $report->fill_percent === null ? '' : $report->fill_percent.'%'], ';');

            fclose($out);
        }, 'event-'.$event->id.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Период «с — по»: только строгий формат ГГГГ-ММ-ДД,
     * некорректные значения не применяются (как в /audit).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function period(Request $request): array
    {
        $from = $request->query('from', '');
        $to = $request->query('to', '');

        return [
            is_string($from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && Carbon::canBeCreatedFromFormat($from, 'Y-m-d')
                ? $from : null,
            is_string($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && Carbon::canBeCreatedFromFormat($to, 'Y-m-d')
                ? $to : null,
        ];
    }

    private function presenceLabel(?AttendanceMark $mark): string
    {
        return $mark === null ? '—' : ($mark->present ? 'Да' : 'Нет');
    }
}
