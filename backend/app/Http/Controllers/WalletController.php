<?php

namespace App\Http\Controllers;

use App\Http\Requests\WalletRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-2. Semua query lewat $request->user()->wallets() sehingga dompet pengguna lain menghasilkan 404.
class WalletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->wallets()->withBalance()->orderBy('name')->get());
    }

    public function store(WalletRequest $request): JsonResponse
    {
        $wallet = $request->user()->wallets()->create($request->validated());

        return response()->json($this->find($request, $wallet->id), 201);
    }

    public function update(WalletRequest $request, string $wallet): JsonResponse
    {
        $this->find($request, $wallet)->update($request->validated());

        return response()->json($this->find($request, $wallet));
    }

    public function destroy(Request $request, string $wallet): JsonResponse
    {
        $model = $this->find($request, $wallet);
        if ($model->isInUse()) {
            return response()->json(['message' => 'Dompet tidak bisa dihapus karena sudah punya transaksi, transfer, atau jadwal berulang.'], 409);
        }
        $model->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, string|int $id)
    {
        return $request->user()->wallets()->withBalance()->findOrFail($id);
    }
}
