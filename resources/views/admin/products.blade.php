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

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="mb-3 text-sm font-bold">Đơn bán gần đây</p>
        <ul class="space-y-1 text-xs text-slate-600">
            @forelse($orders as $order)
                <li><span class="font-mono font-bold">{{ $order->order_code }}</span> · {{ $order->venue->name }} ·
                    @foreach($order->items as $item){{ $item->quantity }} × {{ $item->product?->name }}@endforeach
                    · {{ number_format($order->total_amount, 0, ',', '.') }} đ · {{ $order->created_at->format('H:i d/m') }}</li>
            @empty
                <li>Chưa có đơn bán.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
