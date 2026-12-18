<?php

namespace App\Http\Controllers;

use App\Services\ExcelReport;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request)
    {
        return view('admin.reports', $this->reportData($request));
    }

    /**
     * Xuất báo cáo đang xem ra Excel.
     */
    public function export(Request $request, ExcelReport $excel): BinaryFileResponse
    {
        $request->validate(['type' => ['nullable', 'in:revenue,court,occupancy']]);
        $data = $this->reportData($request);
        $type = $request->query('type', 'revenue');

        [$header, $rows] = match ($type) {
            'court' => [['Sân', 'Cụm sân', 'Doanh thu'], $data['courtRevenue']->map(fn ($row) => [$row['court'], $row['venue'], $row['revenue']])],
            'occupancy' => [['Khung giờ', 'Phút khả dụng', 'Phút đã đặt', 'Tỷ lệ (%)'], $data['occupancy']['by_hour']->map(fn ($row) => [$row['hour'], $row['available_minutes'], $row['booked_minutes'], $row['rate']])],
            default => [['Kỳ', 'Số đơn', 'Doanh thu'], $data['revenue']->map(fn ($row) => [$row['period'], $row['bookings'], $row['revenue']])],
        };

        $fileName = "bao-cao-{$type}-{$data['from']->format('Ymd')}-{$data['to']->format('Ymd')}.xlsx";
        $path = tempnam(sys_get_temp_dir(), 'gosport-report-');
        try {
            $excel->write($path, $header, $rows);

            return response()->download($path, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $error) {
            unlink($path);
            throw $error;
        }
    }

    private function reportData(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'group' => ['nullable', 'in:day,month'],
        ]);

        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', today()->toDateString()))->startOfDay();
        $group = $request->query('group', 'day');
        $venues = $this->accessibleVenues()->orderBy('name')->get();
        $venue = $venues->firstWhere('id', $request->integer('venue_id'));
        $venueIds = $venue ? [$venue->id] : $venues->pluck('id')->all();
        $occupancyVenue = $venue ?? $venues->first();

        return [
            'from' => $from,
            'to' => $to,
            'group' => $group,
            'venues' => $venues,
            'venueComparison' => $this->reportService->compareVenues($venues, $from, $to),
            'venue' => $venue,
            'occupancyVenue' => $occupancyVenue,
            'revenue' => $this->reportService->revenue($venueIds, $from, $to, $group),
            'courtRevenue' => $this->reportService->revenueByCourt($venueIds, $from, $to),
            'occupancy' => $occupancyVenue
                ? $this->reportService->occupancy($occupancyVenue, $from, $to)
                : ['by_hour' => collect(), 'by_court' => collect()],
        ];
    }
}
