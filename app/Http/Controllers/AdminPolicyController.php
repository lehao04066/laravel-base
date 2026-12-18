<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPolicyController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        return view('admin.policies', [
            'cutoffHours' => PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24)),
            'refundPercentage' => PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100)),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'cancellation_refund_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $before = [
            'cutoff_hours' => PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24)),
            'refund_percentage' => PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100)),
        ];
        DB::transaction(function () use ($data): void {
            PlatformSetting::updateOrCreate(['key' => 'booking_cancel_cutoff_hours'], ['value' => (string) $data['cancellation_cutoff_hours']]);
            PlatformSetting::updateOrCreate(['key' => 'booking_refund_percentage'], ['value' => (string) $data['cancellation_refund_percentage']]);
        });
        ActivityLog::record($request->user(), null, 'policy.booking_defaults_updated', null, 'Cập nhật chính sách hủy/hoàn tiền mặc định.', $before, [
            'cutoff_hours' => (int) $data['cancellation_cutoff_hours'],
            'refund_percentage' => (float) $data['cancellation_refund_percentage'],
        ]);

        return back()->with('success', 'Đã lưu chính sách mặc định. Cụm sân có chính sách riêng tiếp tục áp dụng chính sách riêng.');
    }
}
