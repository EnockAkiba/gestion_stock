<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class SaleService extends BaseService
{
    public function create(array $data): Sale
    {
        return $this->transaction(function() use ($data) {

            // Vérification du stock
            foreach ($data['items'] as $item) {
                $product = Product::find($item['product_id']);
                if (!$product) throw ValidationException::withMessages(['product' => "Produit ID {$item['product_id']} introuvable"]);
                if ($product->stock < $item['quantity']) throw ValidationException::withMessages(['stock' => "Stock insuffisant pour {$product->name}"]);
            }

            // Création de la vente
            $total = collect($data['items'])->sum(fn($i) => $i['quantity'] * $i['price']);
            $sale = Sale::create([
                'customer_id' => $data['customer_id'] ?? null,
                'total' => $total,
            ]);

            // Création des items et diminution du stock
            foreach ($data['items'] as $item) {
                $product = Product::find($item['product_id']);
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
                $product->decrement('stock', $item['quantity']);
            }

            return $sale->load('items.product', 'customer');
        });
    }

    public function update(Sale $sale, array $data): Sale
    {
        return $this->transaction(function() use ($sale, $data) {

            // Traiter les items si fournis
            if (isset($data['items'])) {

                foreach ($data['items'] as $index => $item) {
                    $product = Product::find($item['product_id']);
                    if (!$product) throw ValidationException::withMessages(['product' => "Produit ID {$item['product_id']} introuvable"]);

                    // Vérifier si cet item existait déjà
                    $oldItem = $sale->items->firstWhere('product_id', $item['product_id']);
                    $oldQty = $oldItem?->quantity ?? 0;
                    $diff = $item['quantity'] - $oldQty;

                    if ($diff > 0 && $product->stock < $diff) {
                        throw ValidationException::withMessages(['stock' => "Stock insuffisant pour {$product->name}"]);
                    }

                    // Ajuster le stock
                    $product->decrement('stock', max($diff,0));
                    $product->increment('stock', max(-$diff,0));
                }

                // Supprimer tous les anciens items et recréer les nouveaux
                $sale->items()->delete();
                foreach ($data['items'] as $item) {
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
            }

            // Recalculer le total
            $total = $sale->items->sum(fn($i) => $i->quantity * $i->price);
            $sale->update([
                'customer_id' => $data['customer_id'] ?? $sale->customer_id,
                'total' => $total,
            ]);

            return $sale->load('items.product', 'customer');
        });
    }

    public function delete(Sale $sale, $performedBy)
    {
        return $this->transaction(function() use ($sale) {

            // Restaurer le stock des produits
            foreach ($sale->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }

            $sale->delete();
        });
    }
}
