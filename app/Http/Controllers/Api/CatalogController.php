<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    // عرض جميع الخدمات والفئات والمنتجات
    public function index()
    {
        $services = Service::where('is_active', true)
            ->with([
                'categories' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('sort_order')
                        ->with([
                            'products' => function ($query) {
                                $query->where('is_available', true)
                                    ->orderBy('sort_order')
                                    ->with('translations');
                            }
                        ]);
                }
            ])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Services retrieved successfully',
            'data' => $services,
        ]);
    }

    // عرض خدمة واحدة حسب اسمها المختصر
    public function show(string $slug)
    {
        $service = Service::where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'categories' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('sort_order')
                        ->with([
                            'products' => function ($query) {
                                $query->where('is_available', true)
                                    ->with('translations');
                            }
                        ]);
                }
            ])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $service,
        ]);
    }
}
