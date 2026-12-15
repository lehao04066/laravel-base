<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminVoucherController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');
        $isSuperAdmin = $request->user()->isSuperAdmin();
        $editVoucher = $request->filled('edit')
            ? $this->manageableVouchers($request)->find($request->integer('edit'))
            : null;

        $vouchers = $this->manageableVouchers($request)
            ->with('venue')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $venues = $this->accessibleVenues()->orderBy('name')->get();

        return view('admin.vouchers.index', compact('vouchers', 'search', 'status', 'editVoucher', 'venues', 'isSuperAdmin'));
    }

    public function store(Request $request)
    {
        Voucher::create($this->validatedData($request));

        return to_route('admin.vouchers.index')->with('success', 'Đã thêm voucher vào kho.');
    }

    public function update(Request $request, Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);
        $voucher->update($this->validatedData($request, $voucher));

        return to_route('admin.vouchers.index')->with('success', 'Đã cập nhật voucher.');
    }

    public function toggle(Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', $voucher->is_active ? 'Đã bật voucher.' : 'Đã tắt voucher.');
    }

    /**
     * QTV tổng thấy mọi mã; QTV sân chỉ thấy mã riêng của cụm sân mình.
     */
    private function manageableVouchers(Request $request)
    {
        return Voucher::query()->when(
            ! $request->user()->isSuperAdmin(),
            fn ($query) => $query->whereIn('venue_id', $this->accessibleVenueIds())
        );
    }

    private function authorizeVoucher(Voucher $voucher): void
    {
        $voucher->venue_id
            ? $this->authorizeVenue((int) $voucher->venue_id)
            : $this->authorizeSuperAdmin();
    }

    private function validatedData(Request $request, ?Voucher $voucher = null): array
    {
        $validated = $request->validate([
            // Để trống = mã toàn hệ thống (chỉ QTV tổng được tạo)
            'venue_id' => [$request->user()->isSuperAdmin() ? 'nullable' : 'required', 'integer', 'exists:venues,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->ignore($voucher?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', Rule::in(['fixed', 'percent'])],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['required', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'venue_id.required' => 'Vui lòng chọn cụm sân áp dụng mã.',
            'code.required' => 'Vui lòng nhập mã voucher.',
            'code.unique' => 'Mã voucher đã tồn tại.',
            'title.required' => 'Vui lòng nhập tên voucher.',
            'discount_value.required' => 'Vui lòng nhập giá trị giảm.',
            'usage_limit.required' => 'Vui lòng nhập số lượng voucher.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
        ]);

        if (! empty($validated['venue_id'])) {
            $this->authorizeVenue((int) $validated['venue_id']);
        }

        $validated['venue_id'] = $validated['venue_id'] ?? null;
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
