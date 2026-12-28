<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request, PublicPortalService $portal): View
    {
        $filters = [
            'scheme_id' => ctype_digit((string) $request->query('scheme_id', '')) ? (int) $request->query('scheme_id') : null,
            'tuk_id' => ctype_digit((string) $request->query('tuk_id', '')) ? (int) $request->query('tuk_id') : null,
            'date' => $this->normalizeDate($request->query('date')),
            'month' => $this->normalizeMonth($request->query('month')),
        ];

        $options = $portal->scheduleFilterOptions();

        if ($filters['scheme_id'] !== null && ! $options['schemes']->contains('id', $filters['scheme_id'])) {
            $filters['scheme_id'] = null;
        }

        if ($filters['tuk_id'] !== null && ! $options['tuks']->contains('id', $filters['tuk_id'])) {
            $filters['tuk_id'] = null;
        }

        return view('public-portal.schedules.index', [
            'identity' => $portal->identity(),
            'schedules' => $portal->paginateSchedules($filters, 10),
            'calendar' => $portal->calendar($filters),
            'filters' => $filters,
            'schemes' => $options['schemes'],
            'tuks' => $options['tuks'],
        ]);
    }

    public function show(int $schedule, PublicPortalService $portal): View
    {
        return view('public-portal.schedules.show', [
            'identity' => $portal->identity(),
            ...$portal->scheduleDetail($schedule),
        ]);
    }

    private function normalizeDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) === 1
            && checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return $value;
        }

        return null;
    }

    private function normalizeMonth(mixed $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value) === 1) {
            return $value;
        }

        return null;
    }
}
