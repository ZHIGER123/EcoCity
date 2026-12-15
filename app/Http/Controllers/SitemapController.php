<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\Response;

/**
 * Динамический /sitemap.xml (п. 3.3): публичные страницы и все
 * мероприятия, кроме черновиков, с lastmod по дате изменения записи.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = rtrim(config('app.url'), '/');

        $pages = [
            ['loc' => $baseUrl.'/', 'lastmod' => null],
            ['loc' => $baseUrl.'/about', 'lastmod' => null],
            ['loc' => $baseUrl.'/events', 'lastmod' => null],
            ['loc' => $baseUrl.'/volunteer', 'lastmod' => null],
        ];

        $events = Event::query()
            ->where('status', '!=', EventStatus::Draft->value)
            ->orderBy('id')
            ->get(['id', 'updated_at']);

        foreach ($events as $event) {
            $pages[] = [
                'loc' => $baseUrl.'/events/'.$event->id,
                'lastmod' => $event->updated_at?->toAtomString(),
            ];
        }

        return response()
            ->view('pages.sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
