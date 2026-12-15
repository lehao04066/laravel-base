<?php

namespace App\Services;

use App\Models\PosOrder;
use App\Models\Product;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryService
{
    public function restock(Product $product, int $quantity, User $user, ?string $note = null): Product
    {
        return DB::transaction(function () use ($product, $quantity, $user, $note) {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $product->increment('stock_quantity', $quantity);
            $product->movements()->create([
                'type' => 'in_purchase',
                'quantity' => $quantity,
                'note' => $note,
                'created_by_user_id' => $user->id,
            ]);

            return $product;
        });
    }

    /**
     * Bán dịch vụ kèm: trừ kho ngay, không cho bán khi không đủ hàng.
     */
    public function sell(Product $product, int $quantity, User $staff, string $paymentMethod = 'cash', ?string $customerName = null): PosOrder
    {
        return DB::transaction(function () use ($product, $quantity, $staff, $paymentMethod, $customerName) {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if (! $product->is_active) {
                throw new Exception("{$product->name} đang ngừng bán.");
            }
            if ($product->stock_quantity < $quantity) {
                throw new Exception("{$product->name} chỉ còn {$product->stock_quantity} trong kho, không đủ để bán.");
            }

            $total = (float) $product->selling_price * $quantity;
            $order = PosOrder::create([
                'order_code' => 'POS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'venue_id' => $product->venue_id,
                'staff_id' => $staff->id,
                'customer_name' => $customerName,
                'total_amount' => $total,
                'payment_method' => $paymentMethod,
                'status' => 'paid',
            ]);
            $order->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->selling_price,
                'total_price' => $total,
            ]);

            $product->decrement('stock_quantity', $quantity);
            $product->movements()->create([
                'type' => 'out_sale',
                'quantity' => -$quantity,
                'reference_id' => $order->order_code,
                'created_by_user_id' => $staff->id,
            ]);

            return $order;
        });
    }
}
