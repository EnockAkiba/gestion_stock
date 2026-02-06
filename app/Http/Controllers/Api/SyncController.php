<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\SyncService;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    protected SyncService $syncService;

    public function __construct(SyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    public function sync(Request $request)
    {
        $data = $request->validate([
            'clients' => 'array',
            'products' => 'array',
            'sales' => 'array',
        ]);

        $mapping = $this->syncService->sync($data);

        return response()->json([
            'success' => true,
            'mapping' => $mapping
        ]);
    }
}
