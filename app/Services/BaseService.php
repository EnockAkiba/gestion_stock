<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class BaseService
{
    // Méthodes communes pour les services
    public function transaction(callable $callback)
    {
        return DB::transaction($callback);
    }
}