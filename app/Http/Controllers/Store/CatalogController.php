<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('category', ''));

        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'image_path']);

        $products = Product::query()
            ->with('category:id,name,slug')
            ->where('is_active', true)
            ->where('is_published', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($categorySlug !== '', function ($q) use ($categorySlug) {
                $q->whereHas('category', fn ($cq) => $cq->where('slug', $categorySlug));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('color', 'like', "%{$search}%")
                        ->orWhere('size', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'brand' => $p->brand,
                'size' => $p->size,
                'color' => $p->color,
                'sale_price' => $p->sale_price,
                'stock' => $p->stock,
                'main_image_url' => $p->main_image_url,
                'category' => $p->category ? [
                    'id' => $p->category->id,
                    'name' => $p->category->name,
                    'slug' => $p->category->slug,
                ] : null,
            ]);

        return Inertia::render('Store/Catalog', [
            'categories' => $categories,
            'products' => $products,
            'filters' => [
                'search' => $search,
                'category' => $categorySlug,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $product = Product::query()
            ->with(['category:id,name,slug', 'images'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('is_published', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();

        return Inertia::render('Store/ProductShow', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'brand' => $product->brand,
                'size' => $product->size,
                'color' => $product->color,
                'sale_price' => $product->sale_price,
                'stock' => $product->stock,
                'main_image_url' => $product->main_image_url,
                'images' => $product->images->map(fn ($img) => [
                    'id' => $img->id,
                    'image_url' => $img->image_url,
                ]),
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                ] : null,
            ],
        ]);
    }
}