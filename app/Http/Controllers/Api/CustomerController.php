<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Customers;
use App\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    protected CustomerService $customerService;

    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    public function index()
    {
        $customers = Customers::all();
        return response()->json(['customers' => $customers]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone' => 'nullable|string|unique:customers,phone',
        ]);

        $customer = $this->customerService->createCustomer($data);

        return response()->json([
            'success' => true,
            'message' => 'Client créé avec succès',
            'customer' => $customer
        ], 201);
    }

    public function show(Customers $customer)
    {
        return response()->json(['customer' => $customer]);
    }

    public function update(Customers $customer, Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:customers,email,' . $customer->id,
            'phone' => 'sometimes|required|string|unique:customers,phone,' . $customer->id,
        ]);

        $customer = $this->customerService->update($customer, $data);

        return response()->json([
            'success' => true,
            'message' => 'Client mis à jour',
            'customer' => $customer
        ]);
    }

    public function destroy(Customers $customer, Request $request)
    {
        $performedBy = $request->user();

        if (!$performedBy) {
            throw ValidationException::withMessages([
                'auth' => 'Action non autorisée'
            ]);
        }

        $this->customerService->delete($customer, $performedBy);

        return response()->json([
            'success' => true,
            'message' => 'Client supprimé'
        ]);
    }
}
