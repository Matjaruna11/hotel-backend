<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTranslation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminServiceController extends Controller
{
    // عرض الخدمات
    public function services()
    {
        return response()->json([
            'success' => true,
            'data' => Service::with('categories.products.translations')->get(),
        ]);
    }

    // إضافة خدمة
    public function storeService(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'unique:services,slug'],
            'name' => ['required', 'array'],
            'description' => ['nullable', 'array'],
            'image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $service = Service::create($data);

        return response()->json([
            'success' => true,
            'data' => $service,
        ], 201);
    }

    // تعديل خدمة
    public function updateService(Request $request, $id)
    {
        $service = Service::findOrFail($id);

        $data = $request->validate([
            'slug' => [
                'sometimes',
                'alpha_dash',
                Rule::unique('services', 'slug')->ignore($service->id),
            ],
            'name' => ['sometimes', 'array'],
            'description' => ['nullable', 'array'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $service->update($data);

        return response()->json([
            'success' => true,
            'data' => $service,
        ]);
    }

    // إضافة فئة
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'name' => ['required', 'array'],
            'image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $category = Category::create($data);

        return response()->json([
            'success' => true,
            'data' => $category,
        ], 201);
    }

    // تعديل فئة
    public function updateCategory(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'array'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category->update($data);

        return response()->json([
            'success' => true,
            'data' => $category,
        ]);
    }

    // إضافة منتج
    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['nullable', 'string', 'unique:products,sku'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'in:SAR'],
            'image' => ['nullable', 'string', 'max:255'],
            'translations' => ['required', 'array'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string'],
        ]);

        $product = DB::transaction(function () use ($data) {

            $product = Product::create([
                'category_id' => $data['category_id'],
                'sku' => $data['sku'] ?? null,
                'price' => $data['price'],
                'currency' => $data['currency'] ?? 'SAR',
                'image' => $data['image'] ?? null,
                'is_available' => true,
            ]);

            foreach ($data['translations'] as $locale => $translation) {
                if (!in_array($locale, ['ar', 'en', 'fr', 'id', 'tr', 'uz'])) {
                    continue;
                }

                ProductTranslation::create([
                    'product_id' => $product->id,
                    'locale' => $locale,
                    'name' => $translation['name'],
                    'description' => $translation['description'] ?? null,
                ]);
            }

            return $product->load('translations');
        });

        return response()->json([
            'success' => true,
            'data' => $product,
        ], 201);
    }

    // تعديل منتج
    public function updateProduct(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $data = $request->validate([
            'category_id' => ['sometimes', 'exists:categories,id'],
            'sku' => [
                'sometimes',
                'nullable',
                'string',
                Rule::unique('products', 'sku')->ignore($product->id),
            ],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
            'translations' => ['sometimes', 'array'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($product, $data) {

            $product->update(collect($data)->except('translations')->all());

            foreach ($data['translations'] ?? [] as $locale => $translation) {
                if (!in_array($locale, ['ar', 'en', 'fr', 'id', 'tr', 'uz'])) {
                    continue;
                }

                ProductTranslation::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'locale' => $locale,
                    ],
                    [
                        'name' => $translation['name'],
                        'description' => $translation['description'] ?? null,
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'data' => $product->fresh('translations'),
        ]);
    }
}