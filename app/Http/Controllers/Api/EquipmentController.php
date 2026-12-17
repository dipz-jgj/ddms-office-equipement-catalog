<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEquipmentRequest;
use App\Http\Requests\Api\UpdateEquipmentRequest;
use App\Models\Equipment;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Equipment::query()->with('category')->orderBy('id')->get(),
            'message' => 'Success.',
        ]);
    }

    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        try {
            $equipment = Equipment::query()->create($request->validated())->load('category');
        } catch (QueryException $exception) {
            if ($this->isCodeUniqueViolation($exception)) {
                return $this->duplicateCodeResponse();
            }

            throw $exception;
        }

        return response()->json([
            'data' => $equipment,
            'message' => 'Equipment created.',
        ], 201);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): JsonResponse
    {
        try {
            $equipment->update($request->validated());
        } catch (QueryException $exception) {
            if ($this->isCodeUniqueViolation($exception)) {
                return $this->duplicateCodeResponse();
            }

            throw $exception;
        }

        return response()->json([
            'data' => $equipment->fresh('category'),
            'message' => 'Equipment updated.',
        ]);
    }

    public function destroy(Equipment $equipment): JsonResponse
    {
        $equipment->delete();

        return response()->json(null, 204);
    }

    private function isCodeUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'equipments_code_unique') ||
            str_contains($message, 'equipments.code');
    }

    private function duplicateCodeResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'The given data was invalid.',
            'errors' => [
                'code' => ['The code has already been taken.'],
            ],
        ], 422);
    }
}
