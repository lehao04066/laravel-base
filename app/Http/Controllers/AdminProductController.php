<?php

namespace App\Http\Controllers;

use App\Models\PosOrder;
use App\Models\Product;
use App\Services\InventoryService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function __construct(private readonly InventoryService $inventoryService) {}

    public function index()
    {
        $venueIds = $this->accessibleVenueIds();
        $products = Product::with('venue')->whereIn('venue_id', $venueIds)->orderBy('venue_id')->orderBy('name')->get();
        $orders = PosOrder::with(['items.product', 'venue'])->whereIn('venue_id', $venueIds)->latest()->limit(15)->get();
        $venues = $this->accessibleVenues()->orderBy('name')->get();

        return view('admin.products', compact('products', 'orders', 'venues'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'name' => ['required', 'string', 'max:255'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
        ]);
        $this->authorizeVenue((int) $data['venue_id']);

        Product::create($data + [
            'sku' => 'SP-'.Str::upper(Str::random(8)),
            'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
            'is_active' => true,
        ]);

        return back()->with('success', 'Đã thêm dịch vụ / sản phẩm.');
    }

    public function restock(Request $request, Product $product)
    {
        $this->authorizeVenue((int) $product->venue_id);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->inventoryService->restock($product, (int) $data['quantity'], $request->user(), $data['note'] ?? null);

        return back()->with('success', "Đã nhập thêm {$data['quantity']} {$product->name}.");
    }

    public function sell(Request $request, Product $product)
    {
        $this->authorizeVenue((int) $product->venue_id);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'customer_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $order = $this->inventoryService->sell($product, (int) $data['quantity'], $request->user(), $data['payment_method'], $data['customer_name'] ?? null);
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Đã bán {$data['quantity']} {$product->name} (đơn {$order->order_code}).");
    }

    public function toggle(Product $product)
    {
        $this->authorizeVenue((int) $product->venue_id);
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Đã mở bán lại.' : 'Đã ngừng bán.');
    }
}
