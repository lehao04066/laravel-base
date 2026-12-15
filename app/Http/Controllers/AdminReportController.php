<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request)
    {
        return view('admin.reports', $this->reportData($request));
    }

    /**
     * Xuất báo cáo đang xem ra CSV (UTF-8 có BOM để Excel mở đúng tiếng Việt).
     */
    public function export(Request $request): StreamedResponse
    {
        $data = $this->reportData($request);
        $type = $request->query('type', 'revenue');

        [$header, $rows] = match ($type) {
            'court' => [['Sân', 'Cụm sân', 'Doanh thu'], $data['courtRevenue']->map(fn ($row) => [$row['court'], $row['venue'], $row['revenue']])],
            'occupancy' => [['Khung giờ', 'Phút khả dụng', 'Phút đã đặt', 'Tỷ lệ (%)'], $data['occupancy']['by_hour']->map(fn ($row) => [$row['hour'], $row['available_minutes'], $row['booked_minutes'], $row['rate']])],
            default => [['Kỳ', 'Số đơn', 'Doanh thu'], $data['revenue']->map(fn ($row) => [$row['period'], $row['bookings'], $row['revenue']])],
        };

        $fileName = "bao-cao-{$type}-{$data['from']->format('Ymd')}-{$data['to']->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($header, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $header);
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
