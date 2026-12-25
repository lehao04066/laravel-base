<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueComplaint;
use App\Models\VenueComplaintHistory;
use App\Mail\VenueComplaintSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class CustomerSupportController extends Controller
{
    public function index(Request $request): View
    {
        $venues = Venue::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $prefillBooking = null;
        $prefillMessage = '';
        if ($request->filled('booking_id')) {
            $prefillBooking = Booking::query()
                ->with(['venue', 'items.court'])
                ->where('user_id', $request->user()->id)
                ->findOrFail($request->integer('booking_id'));
            $slotLines = $prefillBooking->items->map(fn ($item) => '- '.($item->court?->name ?? 'Sân con').' · '.\App\Support\CourtTime::display($item->start_time).'–'.\App\Support\CourtTime::display($item->end_time))->implode("\n");
            $bookingStatus = [
                'pending_payment' => 'Đang chờ thanh toán', 'confirmed' => 'Đã xác nhận',
                'checked_in' => 'Đã check-in', 'completed' => 'Đã hoàn thành',
                'cancelled' => 'Đã hủy', 'expired' => 'Đã hết hạn',
            ][$prefillBooking->status] ?? $prefillBooking->status;
            $paymentStatus = [
                'unpaid' => 'Chưa thanh toán', 'partially_paid' => 'Đã thanh toán một phần', 'paid' => 'Đã thanh toán đủ',
            ][$prefillBooking->payment_status] ?? $prefillBooking->payment_status;
            $prefillMessage = "Tôi muốn khiếu nại về đơn đặt sân {$prefillBooking->booking_code}.\nCụm sân: ".($prefillBooking->venue?->name ?? 'Không xác định')."\nNgày chơi: ".$prefillBooking->booking_date->format('d/m/Y')."\nSân và khung giờ:\n".$slotLines."\nTrạng thái đơn: {$bookingStatus}\nTrạng thái thanh toán: {$paymentStatus}\n\nNội dung khiếu nại và mong muốn được hỗ trợ:\n";
        }
        $complaints = VenueComplaint::query()
            ->with(['venue', 'respondedBy', 'history'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('customer.support', compact('venues', 'complaints', 'prefillBooking', 'prefillMessage'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'venue_id' => ['nullable', 'required_without:booking_id', 'integer', 'exists:venues,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'category' => ['required', 'in:service,booking,payment,facility,staff,other'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ], [
            'venue_id.required' => 'Vui lòng chọn cụm sân cần liên hệ.',
            'category.required' => 'Vui lòng chọn nhóm vấn đề.',
            'subject.required' => 'Vui lòng nhập tiêu đề.',
            'message.required' => 'Vui lòng mô tả nội dung cần hỗ trợ.',
            'message.min' => 'Nội dung cần có ít nhất 10 ký tự.',
        ]);

        $booking = null;
        if (! empty($validated['booking_id'])) {
            $booking = Booking::query()->where('user_id', $request->user()->id)->findOrFail($validated['booking_id']);
            $validated['venue_id'] = $booking->venue_id;
            $validated['category'] = 'booking';
        }
        $venueQuery = Venue::query();
        if (! $booking) {
            $venueQuery->where('is_active', true);
        }
        $venue = $venueQuery->findOrFail($validated['venue_id']);

        $complaint = DB::transaction(function () use ($request, $validated, $venue, $booking): VenueComplaint {
            $complaint = VenueComplaint::create([
                ...$validated,
                'booking_id' => $booking?->id,
                'user_id' => $request->user()->id,
                'venue_id' => $venue->id,
                'status' => 'open',
            ]);
            VenueComplaintHistory::create([
                'venue_complaint_id' => $complaint->id,
                'actor_user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => 'open',
                'response' => null,
            ]);

            $venueAdminIds = DB::table('role_user')
                ->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->join('users', 'users.id', '=', 'role_user.user_id')
                ->where('roles.name', 'admin')
                ->where('role_user.venue_id', $venue->id)
                ->where('users.is_active', true)
                ->pluck('users.id');

            $superAdminIds = User::query()
                ->where('role', 'super_admin')
                ->where('is_active', true)
                ->pluck('id');

            $recipients = $venueAdminIds
                ->mapWithKeys(fn ($id) => [(int) $id => 'venue_admin'])
                ->union($superAdminIds->mapWithKeys(fn ($id) => [(int) $id => 'super_admin']));

            foreach ($recipients as $userId => $recipientType) {
                $complaint->recipients()->create([
                    'user_id' => $userId,
                    'recipient_type' => $recipientType,
                ]);
            }

            return $complaint;
        });

        $recipients = $complaint->recipients()->with('user')->get();
        $mailer = (string) config('mail.default');
        $smtpPasswordMissing = $mailer === 'smtp' && blank(config('mail.mailers.smtp.password'));
        $failedEmails = [];
        if ($recipients->isEmpty()) {
            $failedEmails[] = '(chưa có QTV được phân công cho cụm sân)';
        }
        foreach ($recipients as $recipient) {
            $email = trim((string) $recipient->user?->email);
            if ($email === '') {
                $failedEmails[] = '(tài khoản QTV chưa có email)';
                continue;
            }
            if (in_array($mailer, ['log', 'array'], true) || $smtpPasswordMissing) {
                $failedEmails[] = $email;
                continue;
            }

            try {
                Mail::to($email)->send(new VenueComplaintSubmitted($complaint, $recipient->recipient_type));
            } catch (Throwable $exception) {
                report($exception);
                $failedEmails[] = $email;
            }
        }

        if ($failedEmails !== []) {
            $reason = $smtpPasswordMissing
                ? 'MAIL_PASSWORD đang trống; hãy thêm Google App Password vào .env rồi chạy php artisan config:clear.'
                : (in_array($mailer, ['log', 'array'], true)
                    ? 'MAIL_MAILER đang là '.$mailer.', thư chưa được gửi ra ngoài.'
                    : 'vui lòng kiểm tra cấu hình SMTP và email tài khoản QTV.');

            return back()->with('warning', 'Đã lưu khiếu nại và phân công đúng quản trị viên. Email chưa gửi được tới '.implode(', ', $failedEmails).'; '.$reason);
        }

        return back()->with('success', 'Khiếu nại đã được chuyển đến QTV sân và QTV tổng qua email.');
    }
}
