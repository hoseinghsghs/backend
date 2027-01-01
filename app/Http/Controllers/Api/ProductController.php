<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{


    public function index()
    {
        $products = Product::query()
            ->where('is_active', true)
            ->latest()
            ->paginate(5);

        // dd($products);
        return  ProductResource::collection($products);
    }
    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }
    public function update(UpdateProductRequest $request, int $id)
    {
        $product = Product::findOrFail($id);

        $product->update($request->validated());

        return new ProductResource($product);
    }
    public function destroy(int $id)
    {
        $product = Product::findOrFail($id);

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully',
        ], 200);
    }
}
