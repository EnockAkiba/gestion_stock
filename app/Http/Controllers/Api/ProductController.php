<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    protected ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index()
    {
        $products = Product::all();
        return response()->json(['products' => $products]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
        ]);

        $product = $this->productService->createProduct($data);

        return response()->json([
            'success' => true,
            'message' => 'Produit créé avec succès',
            'product' => $product
        ], 201);
    }

    public function show(Product $product)
    {
        return response()->json(['product' => $product]);
    }

    public function update(Product $product, Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|required|integer|min:0',
        ]);

        $product = $this->productService->update($product, $data);

        return response()->json([
            'success' => true,
            'message' => 'Produit mis à jour',
            'product' => $product
        ]);
    }

    public function destroy(Product $product, Request $request)
    {
        $performedBy = $request->user();

        if (!$performedBy) {
            throw ValidationException::withMessages([
                'auth' => 'Action non autorisée'
            ]);
        }

        $this->productService->delete($product, $performedBy);

        return response()->json([
            'success' => true,
            'message' => 'Produit supprimé'
        ]);
    }
}
