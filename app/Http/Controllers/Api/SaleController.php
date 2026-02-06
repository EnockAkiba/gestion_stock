<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    protected SaleService $saleService;

    public function __construct(SaleService $saleService)
    {
        $this->saleService = $saleService;
    }

    public function index()
    {
        $sales = Sale::with('items.product', 'customer')->get();
        return response()->json(['sales' => $sales]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $sale = $this->saleService->create($data);

        return response()->json([
            'success' => true,
            'message' => 'Vente créée avec succès',
            'sale' => $sale
        ], 201);
    }

    public function show(Sale $sale)
    {
        $sale->load('items.product', 'customer');
        return response()->json(['sale' => $sale]);
    }

    public function update(Sale $sale, Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'sometimes|nullable|exists:customers,id',
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.price' => 'required_with:items|numeric|min:0',
        ]);

        $sale = $this->saleService->update($sale, $data);

        return response()->json([
            'success' => true,
            'message' => 'Vente mise à jour',
            'sale' => $sale
        ]);
    }

    public function destroy(Sale $sale, Request $request)
    {
        $performedBy = $request->user();

        if (!$performedBy) {
            throw ValidationException::withMessages([
                'auth' => 'Action non autorisée'
            ]);
        }

        $this->saleService->delete($sale, $performedBy);

        return response()->json([
            'success' => true,
            'message' => 'Vente supprimée'
        ]);
    }

    public function sync(Request $request)
    {
        $data = $request->validate([
            'sales' => 'required|array',
        ]);

        $synced = $this->saleService->sync($data['sales']);

        return response()->json([
            'success' => true,
            'message' => 'Ventes synchronisées',
            'sales' => $synced
        ]);
    }
}
