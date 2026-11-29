<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Admin CRUD for the three master lists (API.md §12.6, endpoints 61–72). They differ only in model, the
// tables that reference them and whether they carry a description, so one controller serves all three.
class MasterDataController extends Controller
{
    // resource => [model, foreign key, referencing tables, has description]
    public const RESOURCES = [
        'platforms' => [Platform::class, 'platform_id', ['assessments', 'community_reports'], false],
        'product-categories' => [ProductCategory::class, 'product_category_id', ['assessments', 'community_reports'], false],
        'fraud-modes' => [FraudMode::class, 'fraud_mode_id', ['community_reports'], true],
    ];

    public function index(Request $request, string $master): JsonResponse
    {
        [$model] = self::RESOURCES[$master];
        $search = trim((string) $request->query('search'));
        $page = $model::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 50), 1), 100));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($m) => $this->present($master, $m)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function store(Request $request, string $master): JsonResponse
    {
        [$model] = self::RESOURCES[$master];

        return response()->json(['data' => $this->present($master, $model::create($this->fields($request, $master)))], 201);
    }

    public function update(Request $request, string $master, int $id): JsonResponse
    {
        $item = $this->find($master, $id);
        $item->update($this->fields($request, $master, $id));

        return response()->json(['data' => $this->present($master, $item)]);
    }

    public function destroy(string $master, int $id): Response
    {
        $item = $this->find($master, $id);
        if ($this->inUse($master, $id)) {
            throw new ApiException('Data ini masih dipakai oleh penilaian atau laporan, jadi tidak bisa dihapus. Ubah namanya saja.', 'MASTER_IN_USE', 409);
        }
        $item->delete();

        return response()->noContent();
    }

    private function find(string $master, int $id): Model
    {
        [$model] = self::RESOURCES[$master];

        return $model::findOrFail($id);
    }

    private function fields(Request $request, string $master, ?int $id = null): array
    {
        [$model, , , $described] = self::RESOURCES[$master];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            ...($described ? ['description' => ['nullable', 'string', 'max:500']] : []),
        ], ['name.required' => 'Nama wajib diisi.', 'name.max' => 'Nama maksimal 100 karakter.']);
        $data['name'] = trim($data['name']);

        // case-insensitive on every database (SQLite compares case-sensitively, MySQL does not)
        $taken = $model::whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])->when($id, fn ($q) => $q->whereKeyNot($id))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Nama ini sudah ada.']);
        }

        return $data;
    }

    private function inUse(string $master, int $id): bool
    {
        [, $fk, $tables] = self::RESOURCES[$master];

        return collect($tables)->contains(fn ($t) => DB::table($t)->where($fk, $id)->exists());
    }

    private function present(string $master, Model $m): array
    {
        $described = self::RESOURCES[$master][3];

        return [
            'id' => $m->id,
            'name' => $m->name,
            ...($described ? ['description' => $m->description] : []),
            'in_use' => $this->inUse($master, $m->id),
        ];
    }
}
