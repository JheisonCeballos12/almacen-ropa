<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id', '');
        $status = $request->query('status', '');

        $products = Product::query()
            ->with('category:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('internal_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', fn ($q) => $q->where('category_id', $categoryId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'low_stock', fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $status,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $mainImagePath = $request->hasFile('main_image')
                ? $request->file('main_image')->store('products', 'public')
                : null;

            $initialStock = (int) $validated['stock'];

            $product = Product::create([
                'category_id' => $validated['category_id'],
                'internal_code' => $validated['internal_code'],
                'barcode' => $validated['barcode'] ?: null,
                'name' => $validated['name'],
                'slug' => $this->generateUniqueSlug($validated['name']),
                'description' => $validated['description'] ?? null,
                'brand' => $validated['brand'] ?? null,
                'size' => $validated['size'] ?? null,
                'color' => $validated['color'] ?? null,
                'cost_price' => $validated['cost_price'],
                'sale_price' => $validated['sale_price'],
                'stock' => $initialStock,
                'min_stock' => (int) $validated['min_stock'],
                'max_stock' => $validated['max_stock'] ?? null,
                'main_image_path' => $mainImagePath,
                'is_active' => (bool) $validated['is_active'],
                'is_published' => (bool) $validated['is_published'],
            ]);

            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $index => $file) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $file->store('products/gallery', 'public'),
                        'sort_order' => $index + 1,
                    ]);
                }
            }

            if ($initialStock > 0) {
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user('web')->id,
                    'movement_type' => 'initial',
                    'quantity_change' => $initialStock,
                    'previous_stock' => 0,
                    'new_stock' => $initialStock,
                    'reference_type' => Product::class,
                    'reference_id' => $product->id,
                    'reason' => 'Stock inicial al crear el producto',
                ]);
            }
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto creado correctamente.');
    }

    public function edit(Product $product): Response
    {
        $product->load('images');

        return Inertia::render('Admin/Products/Form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'is_active']),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated, $product) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $mainImagePath = $locked->main_image_path;

            if ($request->boolean('remove_main_image') && $mainImagePath) {
                Storage::disk('public')->delete($mainImagePath);
                $mainImagePath = null;
            }

            if ($request->hasFile('main_image')) {
                if ($mainImagePath) {
                    Storage::disk('public')->delete($mainImagePath);
                }
                $mainImagePath = $request->file('main_image')->store('products', 'public');
            }

            if (! empty($validated['delete_image_ids'])) {
                $imagesToDelete = ProductImage::where('product_id', $locked->id)
                    ->whereIn('id', $validated['delete_image_ids'])
                    ->get();

                foreach ($imagesToDelete as $img) {
                    Storage::disk('public')->delete($img->image_path);
                    $img->delete();
                }
            }

            if ($request->hasFile('gallery')) {
                $maxOrder = (int) $locked->images()->max('sort_order');
                foreach ($request->file('gallery') as $index => $file) {
                    ProductImage::create([
                        'product_id' => $locked->id,
                        'image_path' => $file->store('products/gallery', 'public'),
                        'sort_order' => $maxOrder + $index + 1,
                    ]);
                }
            }

            $locked->update([
                'category_id' => $validated['category_id'],
                'internal_code' => $validated['internal_code'],
                'barcode' => $validated['barcode'] ?: null,
                'name' => $validated['name'],
                'slug' => $locked->name !== $validated['name']
                    ? $this->generateUniqueSlug($validated['name'], $locked->id)
                    : $locked->slug,
                'description' => $validated['description'] ?? null,
                'brand' => $validated['brand'] ?? null,
                'size' => $validated['size'] ?? null,
                'color' => $validated['color'] ?? null,
                'cost_price' => $validated['cost_price'],
                'sale_price' => $validated['sale_price'],
                'min_stock' => (int) $validated['min_stock'],
                'max_stock' => $validated['max_stock'] ?? null,
                'main_image_path' => $mainImagePath,
                'is_active' => (bool) $validated['is_active'],
                'is_published' => (bool) $validated['is_published'],
            ]);
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return back()->with('success', 'Estado del producto actualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $hasHistory = DB::table('order_items')->where('product_id', $product->id)->exists()
            || DB::table('invoice_items')->where('product_id', $product->id)->exists();

        if ($hasHistory) {
            return back()->with('error', 'No se puede eliminar el producto porque tiene pedidos o facturas asociadas. Puedes inactivarlo.');
        }

        DB::transaction(function () use ($product) {
            $product->load('images');

            if ($product->main_image_path) {
                Storage::disk('public')->delete($product->main_image_path);
            }

            foreach ($product->images as $img) {
                Storage::disk('public')->delete($img->image_path);
            }

            InventoryMovement::where('product_id', $product->id)->delete();
            $product->delete();
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto eliminado correctamente.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (
            Product::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}