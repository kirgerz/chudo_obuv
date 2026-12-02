<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with([
            'category',
            'subcategory',
            'manufacturer',
            'stockItems.size',
        ])->withSum('stockItems as total_stock', 'quantity');

        // Фильтрация, поиск и сортировка доступны авторизованным пользователям
        if ($request->user() !== null) {
            if ($request->filled('search')) {
                $search = mb_strtolower(trim((string) $request->input('search')));
                $query->where(function ($q) use ($search): void {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(description) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(composition) LIKE ?', ["%{$search}%"])
                        ->orWhereHas('manufacturer', fn ($mq) => $mq->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"]));
                });
            }

            if ($request->filled('category_id')) {
                $query->where('category_id', (int) $request->input('category_id'));
            }

            if ($request->filled('subcategory_id')) {
                $query->where('subcategory_id', (int) $request->input('subcategory_id'));
            }

            if ($request->filled('manufacturer_id')) {
                $query->where('manufacturer_id', (int) $request->input('manufacturer_id'));
            }

            if ($request->filled('size_id')) {
                $sizeId = (int) $request->input('size_id');
                $query->whereHas('stockItems', fn ($sq) => $sq->where('size_id', $sizeId)->where('quantity', '>', 0));
            }

            $sort = (string) $request->input('sort', 'default');
            match ($sort) {
                'price_asc' => $query->orderBy('price', 'asc'),
                'price_desc' => $query->orderBy('price', 'desc'),
                'name_asc' => $query->orderBy('name', 'asc'),
                'stock_asc' => $query->orderByRaw('COALESCE(total_stock, 0) ASC'),
                'stock_desc' => $query->orderByRaw('COALESCE(total_stock, 0) DESC'),
                default => $query->orderBy('id', 'asc'),
            };
        } else {
            $query->orderBy('id', 'asc');
        }

        $products = $query->get();

        return view('catalog', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'subcategories' => Subcategory::orderBy('name')->get(),
            'manufacturers' => Manufacturer::orderBy('name')->get(),
            'sizes' => Size::orderBy('value')->get(),
            'cartCount' => array_sum(session('cart', [])),
        ]);
    }
}
