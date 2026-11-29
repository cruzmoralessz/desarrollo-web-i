<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    // Mostrar todos los proveedores.
    public function index(): JsonResponse
    {
        $suppliers = Supplier::with('contacts')
            ->orderBy('id')
            ->get();

        return response()->json([
            'suppliers' => $suppliers
        ]);
    }

    // Registrar un proveedor.
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $data = $request->validated();

        $contacts = $data['contacts'] ?? [];

        unset($data['contacts']);

        $supplier = DB::transaction(function () use ($data, $contacts) {

            $supplier = Supplier::create($data);

            if (!empty($contacts)) {
                $supplier->contacts()->createMany($contacts);
            }

            return $supplier->load('contacts');
        });

        return response()->json([
            'message' => 'Proveedor registrado correctamente.',
            'supplier' => $supplier
        ], 201);
    }

    // Mostrar un proveedor específico.
    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json([
            'supplier' => $supplier->load('contacts')
        ]);
    }

    // Actualizar un proveedor.
    public function update(
        UpdateSupplierRequest $request,
        Supplier $supplier
    ): JsonResponse {

        $data = $request->safe()->all();

        $hasContacts = array_key_exists('contacts', $data);

        $contacts = $data['contacts'] ?? [];

        unset($data['contacts']);

        DB::transaction(function () use (
            $supplier,
            $data,
            $hasContacts,
            $contacts
        ) {

            $supplier->update($data);

            if ($hasContacts) {

                $supplier->contacts()->delete();

                if (!empty($contacts)) {
                    $supplier->contacts()->createMany($contacts);
                }
            }
        });

        return response()->json([
            'message' => 'Proveedor actualizado correctamente.',
            'supplier' => $supplier->refresh()->load('contacts')
        ]);
    }

    // Eliminar un proveedor.
    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->delete();

        return response()->json([
            'message' => 'Proveedor eliminado correctamente.'
        ]);
    }
}