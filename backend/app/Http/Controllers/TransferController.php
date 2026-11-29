<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Models\Transfer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-4A. Transfer mengubah saldo dua dompet, tetapi bukan pemasukan/pengeluaran.
class TransferController extends Controller
{
    private const RELATIONS = ['fromWallet:id,name', 'toWallet:id,name'];

    public function index(Request $request): JsonResponse
    {
        $transfers = $request->user()->transfers()->with(self::RELATIONS)->orderByDesc('transfer_date')->orderByDesc('id')->get();

        return response()->json($transfers->map->toApi()->values());
    }

    public function store(TransferRequest $request): JsonResponse
    {
        return $this->respond($request, $request->user()->transfers()->create($request->validated()), 201);
    }

    public function update(TransferRequest $request, string $transfer): JsonResponse
    {
        $model = $request->user()->transfers()->findOrFail($transfer);
        $model->update($request->validated());

        return $this->respond($request, $model);
    }

    public function destroy(Request $request, string $transfer): JsonResponse
    {
        $request->user()->transfers()->findOrFail($transfer)->delete();

        return response()->json(null, 204);
    }

    private function respond(Request $request, Transfer $transfer, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $transfer->load(self::RELATIONS)->toApi(),
            'warning' => $this->negativeWarning($request->user(), $transfer->from_wallet_id),
        ], $status);
    }
}
