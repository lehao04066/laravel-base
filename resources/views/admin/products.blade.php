@extends('layouts.admin')

@section('title', 'Dịch Vụ & Kho - GoSport Admin')
@section('page_title', 'Dịch Vụ Kèm & Tồn Kho')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('admin.products.store') }}" class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-6">
        @csrf
        <select name="venue_id" class="rounded-xl border-slate-200 text-sm">
            @foreach($venues as $venue)
                <option value="{{ $venue->id }}">{{ $venue->name }}</option>
            @endforeach
        </select>
        <input name="name" placeholder="Tên (nước, cầu, thuê vợt...)" class="rounded-xl border-slate-200 text-sm md:col-span-2">
        <input type="number" name="selling_price" placeholder="Giá bán" min="0" class="rounded-xl border-slate-200 text-sm">
        <input type="number" name="stock_quantity" placeholder="Tồn đầu" min="0" class="rounded-xl border-slate-200 text-sm">
        <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Sản phẩm</th>
                    <th class="px-4 py-3 text-left">Cụm sân</th>
                    <th class="px-4 py-3 text-right">Giá</th>
                    <th class="px-4 py-3 text-right">Tồn kho</th>
                    <th class="px-4 py-3">Bán</th>
                    <th class="px-4 py-3">Nhập kho</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($products as $product)
                    <tr class="{{ $product->is_active ? '' : 'opacity-50' }}">
                        <td class="px-4 py-3 font-bold">{{ $product->name }}</td>
                        <td class="px-4 py-3">{{ $product->venue?->name }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($product->selling_price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold {{ $product->stock_quantity === 0 ? 'text-rose-600' : ($product->isLowStock() ? 'text-amber-600' : '') }}">
                            {{ $product->stock_quantity }} {{ $product->stock_quantity === 0 ? '(Hết hàng)' : '' }}
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.products.sell', $product) }}" class="flex gap-1">
                                @csrf
                                <input type="number" name="quantity" value="1" min="1" class="w-16 rounded-lg border-slate-200 text-xs">
                                <select name="payment_method" class="rounded-lg border-slate-200 text-xs"><option value="cash">Tiền mặt</option><option value="transfer">CK</option></select>
                                <button @disabled($product->stock_quantity === 0 || ! $product->is_active) class="rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white disabled:bg-slate-300">Bán</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.products.restock', $product) }}" class="flex gap-1">
                                @csrf
                                <input type="number" name="quantity" value="10" min="1" class="w-16 rounded-lg border-slate-200 text-xs">
                                <button class="rounded-lg bg-slate-700 px-3 text-xs font-bold text-white">Nhập</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.products.toggle', $product) }}">@csrf<button class="text-xs font-bold text-blue-600">{{ $product->is_active ? 'Ngừng bán' : 'Mở bán' }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">Chưa có dịch vụ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><span class="material-symbols-outlined">receipt_long</span></span>
                <div>
                    <h2 class="font-headline text-base font-bold text-slate-900">Đơn bán gần đây</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $orders->count() }} đơn bán mới nhất</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-50 px-3 py-1.5 text-[10px] font-bold text-slate-600">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Đơn tại quầy
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Mã đơn / thời gian</th>
                        <th class="px-4 py-3">Cụm sân / khách</th>
                        <th class="px-4 py-3">Sản phẩm</th>
                        <th class="px-4 py-3">Thanh toán</th>
                        <th class="px-5 py-3 text-right">Tổng tiền</th>
                        <th class="px-5 py-3 text-right">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <span class="block font-mono font-bold text-blue-700">{{ $order->order_code }}</span>
                                <time datetime="{{ $order->created_at->toIso8601String() }}" class="mt-1 block text-[10px] text-slate-500">{{ $order->created_at->format('H:i · d/m/Y') }}</time>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="block font-semibold text-slate-800">{{ $order->venue?->name ?? '—' }}</span>
                                <span class="mt-1 block text-[10px] text-slate-500">{{ $order->customer_name ?: 'Khách tại quầy' }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="space-y-1">
                                    @forelse($order->items as $item)
                                        <p class="text-slate-700"><span class="font-bold">{{ $item->quantity }}×</span> {{ $item->product?->name ?? 'Sản phẩm đã xóa' }}</p>
                                    @empty
                                        <span class="text-slate-400">Không có chi tiết sản phẩm</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-semibold text-slate-600">
                                    <span class="material-symbols-outlined text-sm text-slate-400">{{ $order->payment_method === 'cash' ? 'payments' : 'account_balance' }}</span>
                                    {{ $order->payment_method === 'cash' ? 'Tiền mặt' : 'Chuyển khoản' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-extrabold tabular-nums text-slate-900">{{ number_format($order->total_amount, 0, ',', '.') }} đ</td>
                            <td class="px-5 py-3.5 text-right"><span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700">Đã thanh toán</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center"><span class="material-symbols-outlined text-3xl text-slate-300">receipt_long</span><p class="mt-2 text-sm font-semibold text-slate-500">Chưa có đơn bán nào</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
