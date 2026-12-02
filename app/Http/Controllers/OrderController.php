<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::withCount('items')
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = mb_strtolower(trim((string) $request->input('search')));
            $query->where(function ($q) use ($search): void {
                $q->whereRaw('LOWER(customer_last_name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(customer_first_name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(customer_middle_name, \'\')) LIKE ?', ["%{$search}%"]);
                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        return view('orders.index', [
            'orders' => $query->get(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.stockItem.product.manufacturer', 'items.stockItem.size']);

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function create(): View
    {
        return view('orders.form', [
            'order' => null,
            'users' => User::orderBy('last_name')->orderBy('first_name')->get(),
            'stockItems' => $this->availableStockItems(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateOrderRequest($request);

        $order = DB::transaction(function () use ($data): Order {
            $customer = $this->resolveCustomerData($data);
            $aggregated = $this->aggregateItems($data['items']);

            $stockItems = StockItem::with(['product', 'size'])
                ->whereIn('id', array_keys($aggregated))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $prepared = [];

            foreach ($aggregated as $stockItemId => $qty) {
                $stockItem = $stockItems->get($stockItemId);
                if (! $stockItem || $stockItem->quantity < $qty) {
                    $label = $stockItem ? $stockItem->label() : "Позиция #{$stockItemId}";
                    $avail = $stockItem ? $stockItem->quantity : 0;
                    throw ValidationException::withMessages([
                        'items' => "Недостаточно товара на складе: {$label} (доступно {$avail} шт.).",
                    ]);
                }

                $unitPrice = $stockItem->product->price;
                $total += $unitPrice * $qty;
                $prepared[] = [$stockItem, $qty, $unitPrice];
            }

            $order = Order::create([
                'order_date' => $data['order_date'],
                'user_id' => $customer['user_id'],
                'customer_last_name' => $customer['last_name'],
                'customer_first_name' => $customer['first_name'],
                'customer_middle_name' => $customer['middle_name'],
                'total_amount' => $total,
            ]);

            foreach ($prepared as [$stockItem, $qty, $unitPrice]) {
                $stockItem->decrement('quantity', $qty);
                OrderItem::create([
                    'order_id' => $order->id,
                    'stock_item_id' => $stockItem->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ]);
            }

            return $order;
        });

        return redirect()->route('orders.show', $order)->with('status', "Заказ №{$order->id} создан. Остатки обновлены.");
    }

    public function edit(Order $order): View
    {
        $order->load(['items.stockItem.product', 'items.stockItem.size']);

        return view('orders.form', [
            'order' => $order,
            'users' => User::orderBy('last_name')->orderBy('first_name')->get(),
            'stockItems' => $this->availableStockItems(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $this->validateOrderRequest($request);

        DB::transaction(function () use ($data, $order): void {
            $order->load('items');
            $customer = $this->resolveCustomerData($data);
            $aggregated = $this->aggregateItems($data['items']);

            $allStockIds = array_unique(array_merge(
                $order->items->pluck('stock_item_id')->all(),
                array_keys($aggregated)
            ));

            $stockItems = StockItem::with(['product', 'size'])
                ->whereIn('id', $allStockIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 1. Возвращаем на склад прежние количества из редактируемого заказа
            foreach ($order->items as $oldItem) {
                $stock = $stockItems->get($oldItem->stock_item_id);
                if ($stock) {
                    $stock->increment('quantity', $oldItem->quantity);
                }
            }

            // 2. Проверяем наличие и списываем новые количества
            $total = 0;
            $prepared = [];

            foreach ($aggregated as $stockItemId => $qty) {
                $stockItem = $stockItems->get($stockItemId);
                if (! $stockItem || $stockItem->quantity < $qty) {
                    $label = $stockItem ? $stockItem->label() : "Позиция #{$stockItemId}";
                    $avail = $stockItem ? $stockItem->quantity : 0;
                    throw ValidationException::withMessages([
                        'items' => "Недостаточно товара на складе: {$label} (доступно с учётом возврата: {$avail} шт.).",
                    ]);
                }

                $unitPrice = $stockItem->product->price;
                $total += $unitPrice * $qty;
                $prepared[] = [$stockItem, $qty, $unitPrice];
            }

            $order->items()->delete();

            $order->update([
                'order_date' => $data['order_date'],
                'user_id' => $customer['user_id'],
                'customer_last_name' => $customer['last_name'],
                'customer_first_name' => $customer['first_name'],
                'customer_middle_name' => $customer['middle_name'],
                'total_amount' => $total,
            ]);

            foreach ($prepared as [$stockItem, $qty, $unitPrice]) {
                $stockItem->decrement('quantity', $qty);
                OrderItem::create([
                    'order_id' => $order->id,
                    'stock_item_id' => $stockItem->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ]);
            }
        });

        return redirect()->route('orders.show', $order)->with('status', "Заказ №{$order->id} обновлён. Остатки пересчитаны.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        $orderId = $order->id;

        DB::transaction(function () use ($order): void {
            $order->load('items');
            $stockItems = StockItem::whereIn('id', $order->items->pluck('stock_item_id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($order->items as $item) {
                $stock = $stockItems->get($item->stock_item_id);
                if ($stock) {
                    $stock->increment('quantity', $item->quantity);
                }
            }

            $order->delete();
        });

        return redirect()->route('orders.index')->with('status', "Заказ №{$orderId} удалён, товары возвращены на склад.");
    }

    private function availableStockItems()
    {
        return StockItem::with(['product.manufacturer', 'size'])
            ->get()
            ->sortBy(fn (StockItem $s) => ($s->product?->name ?? '') . sprintf('%05.1f', (float) ($s->size?->value ?? 0)))
            ->values();
    }

    private function validateOrderRequest(Request $request): array
    {
        return $request->validate([
            'order_date' => ['required', 'date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer_last_name' => ['required_without:user_id', 'nullable', 'string', 'max:60'],
            'customer_first_name' => ['required_without:user_id', 'nullable', 'string', 'max:60'],
            'customer_middle_name' => ['nullable', 'string', 'max:60'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'order_date.required' => 'Укажите дату заказа.',
            'customer_last_name.required_without' => 'Выберите клиента из списка или укажите фамилию.',
            'customer_first_name.required_without' => 'Выберите клиента из списка или укажите имя.',
            'items.required' => 'Добавьте хотя бы одну товарную позицию.',
            'items.min' => 'Добавьте хотя бы одну товарную позицию.',
        ]);
    }

    /**
     * @return array{user_id: ?int, last_name: string, first_name: string, middle_name: ?string}
     */
    private function resolveCustomerData(array $data): array
    {
        if (! empty($data['user_id'])) {
            $user = User::findOrFail((int) $data['user_id']);

            return [
                'user_id' => $user->id,
                'last_name' => $data['customer_last_name'] ?: $user->last_name,
                'first_name' => $data['customer_first_name'] ?: $user->first_name,
                'middle_name' => $data['customer_middle_name'] ?: $user->middle_name,
            ];
        }

        return [
            'user_id' => null,
            'last_name' => trim((string) $data['customer_last_name']),
            'first_name' => trim((string) $data['customer_first_name']),
            'middle_name' => trim((string) ($data['customer_middle_name'] ?? '')) ?: null,
        ];
    }

    /**
     * Суммирует одинаковые товарные позиции, если менеджер/админ добавил одну и ту же позицию дважды.
     *
     * @return array<int, int>
     */
    private function aggregateItems(array $items): array
    {
        $aggregated = [];
        foreach ($items as $row) {
            $id = (int) $row['stock_item_id'];
            $qty = (int) $row['quantity'];
            $aggregated[$id] = ($aggregated[$id] ?? 0) + $qty;
        }

        return $aggregated;
    }
}
