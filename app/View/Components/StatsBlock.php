<?php

namespace App\View\Components;

use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Блок «EcoCity в цифрах» (п. 4): один компонент и один сервис
 * для главной страницы и /about — значения берутся из StatsService.
 */
class StatsBlock extends Component
{
    /**
     * @param  array{volunteers: int, teams: int, completed_events: int, attendees: int}  $stats
     */
    public function __construct(public readonly array $stats) {}

    public function render(): View
    {
        return view('components.stats-block');
    }
}
