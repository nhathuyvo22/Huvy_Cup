<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Lấy danh sách danh mục đang hoạt động.
     */
    public function index()
    {
        $categories = Category::where('status', 'active')
            ->latest()
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Lấy thông tin chi tiết một danh mục.
     */
    public function show(int $id)
    {
        $category = Category::where('status', 'active')
            ->find($id);

        if (!$category) {
            return response()->json([
                'message' => 'Không tìm thấy danh mục.'
            ], 404);
        }

        return new CategoryResource($category);
    }
}
