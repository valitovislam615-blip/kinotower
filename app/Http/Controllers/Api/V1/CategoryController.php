<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('films as filmCount')
            ->orderBy('id')
            ->get()
            ->map(function (Category $category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'parentCategory' => $category->parent ? [
                        'id' => $category->parent->id,
                        'name' => $category->parent->name,
                    ] : null,
                    'filmCount' => (int) ($category->filmCount ?? 0),
                ];
            })
            ->values();

        return response()->json([
            'categories' => $categories,
        ], 200);
    }
}