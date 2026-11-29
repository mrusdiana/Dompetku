<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-5. Terpakai = pengeluaran kategori itu pada bulan tersebut dari semua dompet.
class BudgetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']], ['month.*' => 'Pilih bulan.'])['month'];

        return response()->json(self::forMonth($request->user(), $month));
    }

    // Simpan atau perbarui: kategori yang sudah punya budget di bulan itu diperbarui batasnya.
    public function upsert(BudgetRequest $request): JsonResponse
    {
        $data = $request->validated();
        $budget = $request->user()->budgets()->updateOrCreate(
            ['category_id' => $data['category_id'], 'month' => $data['month']],
            ['limit_amount' => $data['limit_amount']],
        );

        $fresh = $request->user()->budgets()->withSpent($data['month'])->with('category:id,name')->findOrFail($budget->id);

        return response()->json($fresh->toApi(), $budget->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, string $budget): JsonResponse
    {
        $request->user()->budgets()->findOrFail($budget)->delete();

        return response()->json(null, 204);
    }

    public static function forMonth(User $user, string $month): array
    {
        return $user->budgets()->where('month', $month)->withSpent($month)->with('category:id,name')
            ->get()->map->toApi()->sortBy('category')->values()->all();
    }
}
