<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Court;
use App\Models\CourtType;
use App\Models\OperatingHour;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Venue;
use App\Models\VenueLocation;
use App\Services\VenueOperationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminVenueController extends Controller
{
    public function index(Request $request)
    {
        $query = Venue::accessibleTo($request->user())->withCount(['courts', 'bookings'])->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($b) use ($q) {
                $b->where('name', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%")
                    ->orWhere('district', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($request->status === 'pending') {
                $query->where(fn ($pending) => $pending->where('approval_status', 'pending')->orWhereNotNull('pending_changes'));
            }
        }

        $venues = $query->paginate(10)->withQueryString();

        return view('admin.venues.index', compact('venues'));
    }

    public function create()
    {
        $locations = VenueLocation::query()->orderBy('city')->orderBy('district')->get();

        return view('admin.venues.create', compact('locations'));
    }

    public function store(Request $request)
    {
        $isSuperAdmin = $request->user()->isSuperAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?84|0)[0-9\s().-]{8,12}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'featured_image' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request): void {
                if (! is_string($value) || ! preg_match('/^\d{2}:\d{2}$/', $value)) {
                    return;
                }
                if ($value !== '00:00' && $value <= (string) $request->input('opening_time')) {
                    $fail('Giờ đóng cửa phải sau giờ mở cửa; 00:00 được hiểu là hết ngày.');
                }
            }],
            'initial_courts_count' => ['nullable', 'integer', 'min:1', 'max:30'],
        ], [
            'name.required' => 'Vui lòng nhập tên cụm sân.',
            'name.max' => 'Tên cụm sân không được vượt quá 255 ký tự.',
            'address.required' => 'Vui lòng nhập địa chỉ cụm sân.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
            'district.required' => 'Vui lòng nhập quận / huyện.',
            'district.max' => 'Quận / huyện không được vượt quá 100 ký tự.',
            'city.max' => 'Tỉnh / thành phố không được vượt quá 100 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'phone.regex' => 'Số điện thoại chưa đúng định dạng Việt Nam (ví dụ: 024 3888 9999 hoặc 0912345678).',
            'email.email' => 'Vui lòng nhập địa chỉ email hợp lệ.',
            'email.max' => 'Email không được vượt quá 100 ký tự.',
            'featured_image.url' => 'Link ảnh phải là URL bắt đầu bằng http:// hoặc https://.',
            'featured_image.max' => 'Link ảnh không được vượt quá 500 ký tự.',
            'description.max' => 'Mô tả không được vượt quá 2.000 ký tự.',
            'opening_time.required' => 'Vui lòng nhập giờ mở cửa.',
            'opening_time.date_format' => 'Giờ mở cửa phải đúng định dạng giờ và phút.',
            'closing_time.required' => 'Vui lòng nhập giờ đóng cửa.',
            'closing_time.date_format' => 'Giờ đóng cửa phải đúng định dạng giờ và phút.',
        ]);

        $initialCourts = (int) ($validated['initial_courts_count'] ?? 4);
        $venue = DB::transaction(function () use ($validated, $initialCourts, $isSuperAdmin, $request) {
            $slug = Str::slug($validated['name']);
            $originalSlug = $slug;
            $counter = 1;
            while (Venue::where('slug', $slug)->exists()) {
                $slug = $originalSlug.'-'.$counter++;
            }

            $venue = Venue::create([
                'owner_id' => auth()->id(),
                'name' => $validated['name'],
                'slug' => $slug,
                'address' => $validated['address'],
                'district' => $validated['district'],
                'city' => $validated['city'] ?? 'Hà Nội',
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'featured_image' => $validated['featured_image'] ?? 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&auto=format&fit=crop&q=80',
                'description' => $validated['description'] ?? null,
                'opening_time' => $validated['opening_time'].':00',
                'closing_time' => $validated['closing_time'].':00',
                'is_active' => true,
                'approval_status' => $isSuperAdmin ? 'approved' : 'pending',
            ]);
            VenueLocation::firstOrCreate([
                'city' => $validated['city'] ?? 'Hà Nội',
                'district' => $validated['district'],
            ]);

            if (! $isSuperAdmin) {
                $request->user()->roles()->attach(Role::where('name', 'admin')->value('id'), ['venue_id' => $venue->id]);
            }

            for ($day = 0; $day <= 6; $day++) {
                OperatingHour::create([
                    'venue_id' => $venue->id,
                    'day_of_week' => $day,
                    'open_time' => $venue->opening_time,
                    'close_time' => $venue->closing_time,
                    'is_closed' => false,
                ]);
            }

            $defaultRules = [
                ['name' => 'Giờ thường ngày trong tuần', 'day_type' => 'weekday', 'start_time' => '06:00:00', 'end_time' => '17:00:00', 'price_per_hour' => 120000, 'is_peak' => false],
                ['name' => 'Giờ vàng tối trong tuần', 'day_type' => 'weekday', 'start_time' => '17:00:00', 'end_time' => '21:00:00', 'price_per_hour' => 200000, 'is_peak' => true],
                ['name' => 'Giờ đêm muộn', 'day_type' => 'weekday', 'start_time' => '21:00:00', 'end_time' => '23:00:00', 'price_per_hour' => 150000, 'is_peak' => false],
                ['name' => 'Khung giờ cuối tuần', 'day_type' => 'weekend', 'start_time' => '06:00:00', 'end_time' => '23:00:00', 'price_per_hour' => 190000, 'is_peak' => true],
            ];
            foreach ($defaultRules as $rule) {
                $venue->pricingRules()->create($rule);
            }

            for ($i = 1; $i <= $initialCourts; $i++) {
                Court::create([
                    'venue_id' => $venue->id,
                    'court_number' => $i,
                    'name' => "Sân {$i} - Standard Pro",
                    'surface_type' => 'Yonex BWF Standard',
                    'is_active' => true,
                ]);
            }

            return $venue;
        });

        return redirect()->route('admin.venues.edit', $venue->id)->with('success', "Đã tạo cụm sân {$venue->name} và {$initialCourts} sân con thành công!"
            .($isSuperAdmin ? '' : ' Cụm sân đang chờ QTV tổng duyệt.'));
    }

    public function edit(int $id)
    {
        $venue = Venue::accessibleTo(request()->user())
            ->with(['amenities', 'courts.courtType', 'courts.maintenanceWindows', 'operatingHours', 'pricingRules'])
            ->findOrFail($id);
        $courtTypes = CourtType::all();
        $amenities = Amenity::query()->orderBy('name')->get();
        $locations = VenueLocation::query()->orderBy('city')->orderBy('district')->get();
        $defaultCancellationCutoffHours = PlatformSetting::read('booking_cancel_cutoff_hours', (int) config('booking.cancellation.cutoff_hours', 24));
        $defaultCancellationRefundPercentage = PlatformSetting::read('booking_refund_percentage', (float) config('booking.cancellation.refund_percentage', 100));

        return view('admin.venues.edit', compact('venue', 'courtTypes', 'amenities', 'locations', 'defaultCancellationCutoffHours', 'defaultCancellationRefundPercentage'));
    }

    public function update(Request $request, int $id)
    {
        $venue = Venue::accessibleTo($request->user())->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?84|0)[0-9\s().-]{8,12}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'featured_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'house_rules' => ['nullable', 'string', 'max:5000'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request): void {
                if (! is_string($value) || ! preg_match('/^\d{2}:\d{2}$/', $value)) {
                    return;
                }
                if ($value !== '00:00' && $value <= (string) $request->input('opening_time')) {
                    $fail('Giờ đóng cửa phải sau giờ mở cửa; 00:00 được hiểu là hết ngày.');
                }
            }],
            'minimum_booking_minutes' => ['sometimes', 'required', 'integer', 'min:30', 'max:240', 'multiple_of:30'],
            'maximum_advance_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:730'],
            'cancellation_cutoff_hours' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:8760'],
            'cancellation_refund_percentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'amenity_ids' => ['nullable', 'array'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],
        ], [
            'featured_image.file' => 'Vui lòng tải lên một tệp ảnh hợp lệ.',
            'featured_image.image' => 'Tệp tải lên phải là hình ảnh.',
            'featured_image.mimes' => 'Ảnh chỉ nhận định dạng JPG, JPEG, PNG hoặc WEBP.',
            'featured_image.max' => 'Ảnh không được vượt quá 5MB.',
            'phone.regex' => 'Số điện thoại chưa đúng định dạng Việt Nam.',
            'amenity_ids.*.exists' => 'Tiện ích được chọn không tồn tại.',
        ]);

        $featuredImage = $venue->getRawOriginal('featured_image');
        if ($request->hasFile('featured_image')) {
            $featuredImage = $this->publicStorageUrl($request, $request->file('featured_image')->store('venues', 'public'));
        }

        $previousOpeningTime = $venue->opening_time;
        $previousClosingTime = $venue->closing_time;
        $openingTime = strlen($validated['opening_time']) === 5 ? $validated['opening_time'].':00' : $validated['opening_time'];
        $closingTime = strlen($validated['closing_time']) === 5 ? $validated['closing_time'].':00' : $validated['closing_time'];

        // Thông tin quan trọng do QTV sân sửa phải chờ QTV tổng duyệt
        $importantChanges = collect([
            'name' => $validated['name'],
            'address' => $validated['address'],
            'district' => $validated['district'],
            'city' => $validated['city'] ?? $venue->city,
        ])->filter(fn ($value, $field) => $value !== $venue->{$field});
        $needsApproval = ! $request->user()->isSuperAdmin() && $importantChanges->isNotEmpty();
        $importantFields = $needsApproval
            ? ['pending_changes' => $importantChanges->all()]
            : $importantChanges->all();

        DB::transaction(function () use (
            $venue,
            $validated,
            $featuredImage,
            $previousOpeningTime,
            $previousClosingTime,
            $openingTime,
            $closingTime,
            $importantFields
        ): void {
            $venue->update($importantFields + [
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'featured_image' => $featuredImage,
                'description' => $validated['description'] ?? null,
                'house_rules' => $validated['house_rules'] ?? null,
                'opening_time' => $openingTime,
                'closing_time' => $closingTime,
                'minimum_booking_minutes' => $validated['minimum_booking_minutes'] ?? $venue->minimum_booking_minutes ?? $venue->slot_duration_minutes ?? 60,
                'maximum_advance_days' => array_key_exists('maximum_advance_days', $validated) ? $validated['maximum_advance_days'] : $venue->maximum_advance_days,
                'cancellation_cutoff_hours' => array_key_exists('cancellation_cutoff_hours', $validated) ? $validated['cancellation_cutoff_hours'] : $venue->cancellation_cutoff_hours,
                'cancellation_refund_percentage' => array_key_exists('cancellation_refund_percentage', $validated) ? $validated['cancellation_refund_percentage'] : $venue->cancellation_refund_percentage,
            ]);
            VenueLocation::firstOrCreate([
                'city' => $venue->city ?: 'Hà Nội',
                'district' => $venue->district,
            ]);

            $venue->amenities()->sync($validated['amenity_ids'] ?? []);

            if ($openingTime !== $previousOpeningTime) {
                OperatingHour::where('venue_id', $venue->id)
                    ->where('open_time', $previousOpeningTime)
                    ->update(['open_time' => $openingTime]);
            }

            if ($closingTime !== $previousClosingTime) {
                OperatingHour::where('venue_id', $venue->id)
                    ->where('close_time', $previousClosingTime)
                    ->update(['close_time' => $closingTime]);
            }
        });

        return back()->with('success', $needsApproval
            ? 'Đã lưu. Thay đổi tên / địa chỉ đang chờ QTV tổng duyệt.'
            : "Đã cập nhật thông tin cụm sân {$venue->name} thành công!");
    }

    public function approve(int $id)
    {
        $this->authorizeSuperAdmin();
        $venue = Venue::findOrFail($id);

        $venue->update(($venue->pending_changes ?? []) + [
            'approval_status' => 'approved',
            'pending_changes' => null,
        ]);

        return back()->with('success', "Đã duyệt cụm sân {$venue->name}.");
    }

    public function reject(int $id)
    {
        $this->authorizeSuperAdmin();
        $venue = Venue::findOrFail($id);

        $venue->update([
            'approval_status' => $venue->approval_status === 'pending' ? 'rejected' : $venue->approval_status,
            'pending_changes' => null,
        ]);

        return back()->with('success', "Đã từ chối yêu cầu của cụm sân {$venue->name}.");
    }

    public function toggleActive(Request $request, VenueOperationService $operationService, int $id)
    {
        $this->authorizeSuperAdmin();
        $venue = Venue::accessibleTo(request()->user())->findOrFail($id);

        if (! $venue->is_active) {
            $operationService->reactivateVenue($venue);

            return back()->with('success', "Đã kích hoạt lại cụm sân {$venue->name} và huỷ các kế hoạch đang chờ.");
        }

        $validated = $request->validate([
            'locked_until' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'locked_until.date_format' => 'Thời điểm mở lại không đúng định dạng.',
            'reason.required' => 'Vui lòng nhập lý do ngưng hoạt động để lập kế hoạch huỷ booking.',
        ]);

        $effectiveAt = now();
        $restoreAt = filled($validated['locked_until'] ?? null)
            ? Carbon::createFromFormat('Y-m-d\\TH:i', $validated['locked_until'])
            : null;
        if ($restoreAt && $restoreAt->lte($effectiveAt)) {
            return back()->withErrors(['locked_until' => 'Thời điểm mở lại phải sau thời điểm hiện tại.'])->withInput();
        }

        $plan = $operationService->scheduleVenueAction(
            $venue,
            'deactivate',
            $effectiveAt,
            $validated['reason'],
            $request->user(),
            $restoreAt
        );
        $operationService->executeDuePlans();
        $plan->refresh();

        return back()->with('success', $restoreAt
            ? "Đã ngưng cụm sân {$venue->name} đến {$restoreAt->format('d/m/Y H:i')} và xử lý booking theo kế hoạch."
            : "Đã ngưng vĩnh viễn cụm sân {$venue->name} và xử lý booking theo kế hoạch.");
    }

    private function publicStorageUrl(Request $request, string $path): string
    {
        return rtrim($request->getBaseUrl(), '/').'/storage/'.ltrim($path, '/');
    }
}
