<?php

namespace App\Services;

use App\Models\Product;

class ProductService extends BaseService
{
    /**
     * Créer un produit
     */
    public function createProduct(array $data): Product
    {
        return $this->transaction(function() use ($data) {
            return Product::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'stock' => $data['stock'] ?? 0,
            ]);
        });
    }
     public function update(Product $product, array $data): Product
    {
        return $this->transaction(function() use ($product, $data) {
            $product->update($data);
            return $product;
        });
    }

    public function delete(Product $product, $performedBy)
    {
        // Optionnel : vérifier permissions
        return $this->transaction(function() use ($product) {
            $product->delete();
        });
    }
}
