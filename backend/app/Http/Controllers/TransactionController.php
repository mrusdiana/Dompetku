<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-4. Semua query lewat $request->user()->transactions() sehingga transaksi pengguna lain menghasilkan 404.
class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'wallet_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $request->user()->transactions()->with(['wallet:id,name', 'category:id,name']);
        if ($month = $filter['month'] ?? null) {
            $start = CarbonImmutable::createFromFormat('!Y-m', $month);
            $query->whereBetween('transaction_date', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
        }
        $query->when($filter['wallet_id'] ?? null, fn ($q, $id) => $q->where('wallet_id', $id))
            ->when($filter['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id));

        $page = $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(10);

        return response()->json([
            'data' => $page->getCollection()->map->toApi()->values(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(TransactionRequest $request): JsonResponse
    {
        $transaction = $request->user()->transactions()->create($request->validated());

        return $this->respond($request, $transaction, 201);
    }

    public function update(TransactionRequest $request, string $transaction): JsonResponse
    {
        $model = $request->user()->transactions()->findOrFail($transaction);
        $model->update($request->validated());

        return $this->respond($request, $model);
    }

    public function destroy(Request $request, string $transaction): JsonResponse
    {
        $request->user()->transactions()->findOrFail($transaction)->delete();

        return response()->json(null, 204);
    }

    private function respond(Request $request, Transaction $transaction, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $transaction->load(['wallet:id,name', 'category:id,name'])->toApi(),
            'warning' => $this->negativeWarning($request->user(), $transaction->wallet_id),
        ], $status);
    }
}
