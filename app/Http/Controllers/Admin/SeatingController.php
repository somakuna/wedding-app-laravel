<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TableShape;
use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\WeddingTable;
use App\Services\SeatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** JSON API vizualnog plana stolova (dostupan samo prijavljenim administratorima). */
class SeatingController extends Controller
{
    public function __construct(private readonly SeatingService $seating) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'tables' => WeddingTable::orderBy('number')->get()->map($this->tableData(...)),
            'guests' => Guest::attending()->alphabetical()->get()->map($this->guestData(...)),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        abort_if(WeddingTable::count() >= config('wedding.max_tables'), 422, 'Dosegnut je najveći broj stolova ('.config('wedding.max_tables').').');

        // Popis gostiju šalje se pri poništavanju brisanja stola.
        $data = $request->validate($this->rules() + ['guest_ids' => ['sometimes', 'array'], 'guest_ids.*' => ['integer']]);

        $table = DB::transaction(function () use ($data) {
            $table = $this->seating->createTable(collect($data)->except('guest_ids')->all());
            Guest::attending()->whereKey($data['guest_ids'] ?? [])->whereNull('wedding_table_id')->update(['wedding_table_id' => $table->id]);

            return $table;
        });

        return response()->json([
            'table' => $this->tableData($table),
            'guest_ids' => $table->guests()->pluck('id'),
        ], 201);
    }

    public function update(Request $request, WeddingTable $table): JsonResponse
    {
        $data = $request->validate($this->rules($table));

        return response()->json(['table' => $this->tableData(
            $this->seating->updateTable($table, $data, $request->boolean('allow_over_capacity')),
        )]);
    }

    public function destroy(WeddingTable $table): Response
    {
        $table->delete();

        return response()->noContent();
    }

    public function assign(Request $request, Guest $guest): JsonResponse
    {
        $data = $request->validate(['table_id' => ['present', 'nullable', 'integer', Rule::exists('wedding_tables', 'id')]]);

        return response()->json(['guest' => $this->guestData(
            $this->seating->assign($guest, $data['table_id'], $request->boolean('allow_over_capacity')),
        )]);
    }

    private function rules(?WeddingTable $table = null): array
    {
        return [
            'number' => ['sometimes', 'integer', 'between:1,999', Rule::unique('wedding_tables', 'number')->ignore($table)],
            'name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shape' => ['sometimes', Rule::enum(TableShape::class)],
            'capacity' => ['sometimes', 'integer', 'between:1,'.config('wedding.max_table_capacity')],
            'position_x' => ['sometimes', 'numeric', 'between:0,1'],
            'position_y' => ['sometimes', 'numeric', 'between:0,1'],
            'rotation' => ['sometimes', 'integer', 'between:0,359'],
        ];
    }

    private function tableData(WeddingTable $table): array
    {
        return $table->only(['id', 'number', 'name', 'capacity', 'position_x', 'position_y', 'rotation']) + ['shape' => $table->shape->value];
    }

    private function guestData(Guest $guest): array
    {
        return ['id' => $guest->id, 'first_name' => $guest->first_name, 'last_name' => $guest->last_name, 'table_id' => $guest->wedding_table_id];
    }
}
