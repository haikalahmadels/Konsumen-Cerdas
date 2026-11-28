<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEduModuleRequest;
use App\Http\Resources\AdminModuleResource;
use App\Models\EduModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EduModuleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search'));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $modules = EduModule::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('summary', 'like', "%{$search}%")))
            ->orderBy('sort_order')->orderBy('id')
            ->paginate($perPage);

        return AdminModuleResource::collection($modules);
    }

    public function store(StoreEduModuleRequest $request): JsonResponse
    {
        // refresh() so column defaults (reading_minutes, is_published…) appear in the response
        return (new AdminModuleResource(EduModule::create($request->validated())->refresh()))->response()->setStatusCode(201);
    }

    public function update(StoreEduModuleRequest $request, EduModule $module): AdminModuleResource
    {
        $module->update($request->validated());

        return new AdminModuleResource($module);
    }

    public function destroy(EduModule $module): Response
    {
        $module->delete();

        return response()->noContent();
    }
}
