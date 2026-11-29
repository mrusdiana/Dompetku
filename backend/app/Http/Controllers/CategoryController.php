<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// PRD FR-3. Semua query lewat $request->user()->categories() sehingga kategori pengguna lain menghasilkan 404.
class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->categories()->orderBy('type')->orderBy('name')->get());
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        return response()->json($request->user()->categories()->create($request->validated()), 201);
    }

    public function update(CategoryRequest $request, string $category): JsonResponse
    {
        $model = $this->find($request, $category);
        // Mengubah tipe kategori yang sudah dipakai akan membuat transaksi/budget lama tidak konsisten.
        if ($request->input('type') !== $model->type && $model->isInUse()) {
            throw ValidationException::withMessages(['type' => 'Tipe tidak bisa diubah karena kategori sudah dipakai.']);
        }
        $model->update($request->validated());

        return response()->json($model);
    }

    public function destroy(Request $request, string $category): JsonResponse
    {
        $model = $this->find($request, $category);
        if ($model->isInUse()) {
            return response()->json(['message' => 'Kategori masih dipakai transaksi, budget, atau jadwal berulang. Pindahkan dulu sebelum menghapus.'], 409);
        }
        $model->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, string $id): Category
    {
        return $request->user()->categories()->findOrFail($id);
    }
}
