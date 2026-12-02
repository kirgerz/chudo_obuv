<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = session('cart', []);
        $stockItems = StockItem::with(['product.manufacturer', 'product.category', 'size'])
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $rows = [];
        $totalAmount = 0;

        foreach ($cart as $stockItemId => $qty) {
            $item = $stockItems->get((int) $stockItemId);
            if (! $item) {
                continue;
            }
            $lineTotal = $item->product->price * (int) $qty;
            $totalAmount += $lineTotal;
            $rows[] = [
                'stock_item' => $item,
                'quantity' => (int) $qty,
                'unit_price' => $item->product->price,
                'line_total' => $lineTotal,
            ];
        }

        return view('cart', [
            'rows' => $rows,
            'totalAmount' => $totalAmount,
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'stock_item_id.required' => 'Выберите размер обуви.',
            'quantity.min' => 'Количество должно быть не меньше 1.',
        ]);

        $stockItem = StockItem::with(['product', 'size'])->findOrFail((int) $data['stock_item_id']);
        $cart = session('cart', []);
        $newQty = (int) ($cart[$stockItem->id] ?? 0) + (int) $data['quantity'];

        if ($stockItem->quantity < $newQty) {
            return back()->withErrors([
                'cart' => "Недостаточно пар на складе для «{$stockItem->product->name}» (размер {$stockItem->size->formattedValue()}). Доступно: {$stockItem->quantity} шт.",
            ]);
        }

        $cart[$stockItem->id] = $newQty;
        session(['cart' => $cart]);

        return back()->with('status', "Товар «{$stockItem->product->name}» (р. {$stockItem->size->formattedValue()}) добавлен в заказ.");
    }

    public function update(Request $request, int $stockItemId): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = session('cart', []);
        if (! isset($cart[$stockItemId])) {
            return redirect()->route('cart');
        }

        $stockItem = StockItem::with(['product', 'size'])->findOrFail($stockItemId);
        if ($stockItem->quantity < (int) $data['quantity']) {
            return back()->withErrors([
                'cart' => "Для «{$stockItem->product->name}» (размер {$stockItem->size->formattedValue()}) доступно только {$stockItem->quantity} шт.",
            ]);
        }

        $cart[$stockItemId] = (int) $data['quantity'];
        session(['cart' => $cart]);

        return redirect()->route('cart')->with('status', 'Количество обновлено.');
    }

    public function remove(int $stockItemId): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$stockItemId]);
        session(['cart' => $cart]);

        return redirect()->route('cart')->with('status', 'Позиция удалена из заказа.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $cart = session('cart', []);
        if ($cart === []) {
            return redirect()->route('cart')->withErrors(['cart' => 'В заказе нет ни одной товарной позиции.']);
        }

        $user = $request->user();

        $order = DB::transaction(function () use ($cart, $user): Order {
            $stockItems = StockItem::with(['product', 'size'])
                ->whereIn('id', array_keys($cart))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $prepared = [];

            foreach ($cart as $stockItemId => $qty) {
                $qty = (int) $qty;
                $item = $stockItems->get((int) $stockItemId);

                if (! $item || $item->quantity < $qty) {
                    $label = $item ? $item->label() : "Позиция #{$stockItemId}";
                    $avail = $item ? $item->quantity : 0;
                    throw ValidationException::withMessages([
                        'cart' => "Недостаточно товара на складе: {$label} (доступно {$avail} шт.).",
                    ]);
                }

                $unitPrice = $item->product->price;
                $total += $unitPrice * $qty;
                $prepared[] = [$item, $qty, $unitPrice];
            }

            $order = Order::create([
                'order_date' => now()->toDateString(),
                'user_id' => $user->id,
                'customer_last_name' => $user->last_name,
                'customer_first_name' => $user->first_name,
                'customer_middle_name' => $user->middle_name,
                'total_amount' => $total,
            ]);

            foreach ($prepared as [$item, $qty, $unitPrice]) {
                $item->decrement('quantity', $qty);

                OrderItem::create([
                    'order_id' => $order->id,
                    'stock_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ]);
            }

            return $order;
        });

        session()->forget('cart');

        return redirect()->route('profile')->with('status', "Заказ №{$order->id} успешно оформлен! Остатки на складе обновлены.");
    }
}
