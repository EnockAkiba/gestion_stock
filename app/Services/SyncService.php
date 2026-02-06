<?php

namespace App\Services;

use App\Models\Customers;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncService extends BaseService
{
    /**
     * Synchronise clients, produits et ventes hors ligne
     *
     * @param array $data
     * @return array Mapping local_id -> server_id
     * @throws ValidationException
     */
    public function sync(array $data): array
    {
        $mapping = [
            'clients' => [],
            'products' => [],
            'sales' => [],
        ];

        return $this->transaction(function() use ($data, &$mapping) {

            // 1️⃣ Clients
            if (!empty($data['clients'])) {
                foreach ($data['clients'] as $client) {
                    $c = Customers::updateOrCreate(
                        ['id' => $client['server_id'] ?? null],
                        ['name' => $client['name'], 'phone' => $client['phone'] ?? null]
                    );
                    $mapping['clients'][$client['local_id']] = $c->id;
                }
            }

            // 2️⃣ Produits
            if (!empty($data['products'])) {
                foreach ($data['products'] as $product) {
                    $p = Product::updateOrCreate(
                        ['id' => $product['server_id'] ?? null],
                        ['name' => $product['name'], 'price' => $product['price'], 'stock' => $product['stock']]
                    );
                    $mapping['products'][$product['local_id']] = $p->id;
                }
            }

            // 3️⃣ Ventes
            if (!empty($data['sales'])) {
                foreach ($data['sales'] as $sale) {

                    // Remplacer le client local_id par server_id
                    $customerId = $mapping['clients'][$sale['customer_local_id']] ?? null;

                    // Calculer le total
                    $total = collect($sale['items'])->sum(fn($i) => $i['quantity'] * $i['price']);

                    $s = Sale::create([
                        'customer_id' => $customerId,
                        'total' => $total,
                    ]);

                    // Créer les items et ajuster le stock
                    foreach ($sale['items'] as $item) {
                        $productId = $mapping['products'][$item['product_local_id']] ?? null;
                        if (!$productId) {
                            throw ValidationException::withMessages(['product' => "Produit inconnu pour item"]);
                        }

                        $product = Product::find($productId);
                        if ($product->stock < $item['quantity']) {
                            throw ValidationException::withMessages(['stock' => "Stock insuffisant pour {$product->name}"]);
                        }

                        SaleItem::create([
                            'sale_id' => $s->id,
                            'product_id' => $product->id,
                            'quantity' => $item['quantity'],
                            'price' => $item['price'],
                        ]);

                        $product->decrement('stock', $item['quantity']);
                    }

                    $mapping['sales'][$sale['local_id']] = $s->id;
                }
            }

            return $mapping;
        });
    }
}
