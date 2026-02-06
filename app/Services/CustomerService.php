<?php

namespace App\Services;

use App\Models\Customers;

class CustomerService extends BaseService
{
    /**
     * Créer un client
     */
    public function createCustomer(array $data): Customers
    {
        return $this->transaction(function () use ($data) {
            return Customers::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
        });
    }
    public function update(Customers $customer, array $data): Customers
    {
        return $this->transaction(function () use ($customer, $data) {
            $customer->update($data);
            return $customer;
        });
    }

    public function delete(Customers $customer, $performedBy)
    {
        return $this->transaction(function () use ($customer) {
            $customer->delete();
        });
    }
}
