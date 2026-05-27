<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $r): JsonResponse
    {
        $q = Product::query();
        if ($s = $r->string('search')) $q->whereRaw(['$or' => [
            ['name' => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
            ['sku'  => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
        ]]);
        return response()->json($q->orderBy('name')->paginate((int) $r->input('per_page', 20)));
    }

    public function store(Request $r): JsonResponse
    {
        $data = $r->validate([
            'name'  => 'required|string|max:200',
            'sku'   => 'nullable|string|max:60',
            'category'    => 'nullable|string',
            'description' => 'nullable|string',
            'unit'  => 'required|string|max:10',
            'hsn'   => 'nullable|string|max:8',
            'sac'   => 'nullable|string|max:8',
            'price' => 'required|numeric|min:0',
            'gst_rate' => 'required|numeric|in:0,0.1,0.25,1,3,5,12,18,28',
            'is_service'  => 'boolean',
            'track_stock' => 'boolean',
            'stock' => 'nullable|integer|min:0',
            'variants' => 'nullable|array',
        ]);
        return response()->json(Product::create($data), 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Product::query()->findOrFail($id));
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $p = Product::query()->findOrFail($id);
        $p->fill($r->all());
        $p->save();
        return response()->json($p);
    }

    public function destroy(string $id): JsonResponse
    {
        Product::query()->findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }
}
