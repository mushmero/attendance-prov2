<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Helper;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class AttendanceReportService
{
    /**
     * Get Normal and Late counts for a dashboard summary period using indexed SQL queries.
     *
     * @return array{normal?: int, late?: int}
     */
    public function getPeriodCounts(string $option): array
    {
        $now = Carbon::now();

        $range = match ($option) {
            'Today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'Weekly' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'Monthly' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'Yearly' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => null,
        };

        if ($range === null) {
            return [];
        }

        $counts = Attendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereBetween('created_at', [$range[0]->toDateTimeString(), $range[1]->toDateTimeString()])
            ->whereIn('status', ['Normal', 'Late'])
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'normal' => (int) ($counts['Normal'] ?? 0),
            'late' => (int) ($counts['Late'] ?? 0),
        ];
    }

    /**
     * Get grouped chart data for the dashboard.
     *
     * @return array{status: bool, result: array<string, mixed>}
     */
    public function getChartSummary(string $filter, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $result = [];
        $status = false;

        if ($filter === 'Custom') {
            if (! empty($dateFrom) && ! empty($dateTo)) {
                $start = Carbon::parse($dateFrom.' 00:00:00')->toDateTimeString();
                $end = Carbon::parse($dateTo.' 23:59:59')->toDateTimeString();

                $rows = Attendance::query()
                    ->select(['status', 'created_at'])
                    ->whereBetween('created_at', [$start, $end])
                    ->get();

                $grouped = $this->groupForChart($rows, 'Y-m-d');
                $result['data'] = Helper::countVal($grouped);
                $label = count($grouped) > 0 ? $grouped : [$dateFrom => $dateFrom, $dateTo => $dateTo];
                $result['label'] = Helper::convertToLabel($label);
                $status = true;
            }

            return ['status' => $status, 'result' => $result];
        }

        $format = match ($filter) {
            'Monthly' => 'F',
            'Yearly' => 'Y',
            default => 'l',
        };

        $now = Carbon::now();
        $query = Attendance::query()->select(['status', 'created_at']);

        if ($filter === 'Daily') {
            $query->whereBetween('created_at', [
                $now->copy()->startOfWeek()->toDateTimeString(),
                $now->copy()->endOfWeek()->toDateTimeString(),
            ]);
        } elseif ($filter === 'Monthly') {
            $query->whereBetween('created_at', [
                $now->copy()->startOfYear()->toDateTimeString(),
                $now->copy()->endOfYear()->toDateTimeString(),
            ]);
        }

        $rows = $query->get();

        $grouped = $this->groupForChart($rows, $format);
        $result['data'] = Helper::countVal($grouped);
        $result['label'] = Helper::convertToLabel($grouped);
        $status = true;

        return ['status' => $status, 'result' => $result];
    }

    /**
     * Filter attendance records for reports & exports using sargable date-range queries.
     *
     * @return Collection<int, Attendance>
     */
    public function getFilteredAttendances(string $filter, ?string $dateFrom = null, ?string $dateTo = null): Collection
    {
        $query = Attendance::query()->orderByDesc('created_at');

        if ($filter === 'Custom' && ! empty($dateFrom) && ! empty($dateTo)) {
            return $query->whereBetween('created_at', [
                Carbon::parse($dateFrom.' 00:00:00')->toDateTimeString(),
                Carbon::parse($dateTo.' 23:59:59')->toDateTimeString(),
            ])->get();
        }

        if ($filter === 'Today') {
            $now = Carbon::now();

            return $query->whereBetween('created_at', [
                $now->copy()->startOfDay()->toDateTimeString(),
                $now->copy()->endOfDay()->toDateTimeString(),
            ])->get();
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, Attendance>  $rows
     */
    private function groupForChart(Collection $rows, string $dateFormat): \Illuminate\Support\Collection
    {
        return $rows
            ->groupBy(static fn (Attendance $row): string => Carbon::parse($row->created_at)->format($dateFormat))
            ->map(static fn ($group): array => [
                'Normal' => $group->where('status', 'Normal'),
                'Late' => $group->where('status', 'Late'),
            ]);
    }
}
