<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringRuleRequest;
use App\Models\RecurringRule;
use App\Services\RecurringRunner;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-6.1–6.3. Mengubah atau menghapus jadwal tidak mengubah transaksi yang sudah terbentuk.
class RecurringRuleController extends Controller
{
    public function __construct(private RecurringRunner $runner) {}

    public function index(Request $request): JsonResponse
    {
        $rules = $request->user()->recurringRules()->with(['wallet:id,name', 'category:id,name'])->orderBy('id')->get();

        return response()->json($rules->map->toApi()->values());
    }

    public function store(RecurringRuleRequest $request): JsonResponse
    {
        $rule = $request->user()->recurringRules()->make($request->validated());
        $rule->forceFill(['is_active' => true, 'occurrence' => 0, 'next_due_date' => $rule->start_date])->save();

        return $this->respond($request, $rule->id, 201);
    }

    public function update(RecurringRuleRequest $request, string $rule): JsonResponse
    {
        $model = $this->find($request, $rule);
        $model->fill($request->validated());
        // Tanggal mulai baru = jadwal baru, dihitung ulang dari awal.
        if ($model->isDirty('start_date')) {
            $model->forceFill(['occurrence' => 0, 'next_due_date' => $model->start_date]);
        }
        $model->save();

        return $this->respond($request, $model->id);
    }

    public function toggle(Request $request, string $rule): JsonResponse
    {
        $model = $this->find($request, $rule);
        $model->is_active = ! $model->is_active;
        // Dilanjutkan setelah dijeda: jatuh tempo selama dijeda dilewati, bukan dibuat mundur.
        if ($model->is_active) {
            $today = CarbonImmutable::today();
            while ($model->next_due_date->lt($today)) {
                $model->occurrence++;
                $model->next_due_date = $model->dueDate($model->occurrence);
            }
        }
        $model->save();

        return $this->respond($request, $model->id);
    }

    public function destroy(Request $request, string $rule): JsonResponse
    {
        // Transaksi yang sudah tercatat tetap ada; recurring_rule_id-nya menjadi NULL (nullOnDelete).
        $this->find($request, $rule)->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, string $id): RecurringRule
    {
        return $request->user()->recurringRules()->findOrFail($id);
    }

    private function respond(Request $request, int $id, int $status = 200): JsonResponse
    {
        $this->runner->run($request->user()->id);
        $rule = $request->user()->recurringRules()->with(['wallet:id,name', 'category:id,name'])->findOrFail($id);

        return response()->json($rule->toApi(), $status);
    }
}
