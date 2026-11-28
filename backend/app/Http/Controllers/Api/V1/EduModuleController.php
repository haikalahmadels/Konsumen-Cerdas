<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ModuleResource;
use App\Models\EduModule;
use App\Models\ModuleProgress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EduModuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(
            ['category' => ['nullable', Rule::in(EduModule::CATEGORIES)]],
            ['category.in' => 'Kategori tidak dikenal.'],
        );

        $modules = EduModule::published()
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->get();
        $done = $this->completedIds($request->user('sanctum'));

        return response()->json([
            'data' => $modules->map(fn ($m) => new ModuleResource($m, $done === null ? null : $done->contains($m->id))),
        ]);
    }

    public function show(Request $request, string $slug): ModuleResource
    {
        $module = EduModule::published()->where('slug', $slug)->firstOrFail();
        $done = $this->completedIds($request->user('sanctum'));

        return new ModuleResource($module, $done === null ? null : $done->contains($module->id), withContent: true);
    }

    public function complete(Request $request, string $slug): JsonResponse
    {
        $module = EduModule::published()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        // Unique (user_id, edu_module_id) + firstOrCreate: repeated or concurrent clicks keep one row and the first time.
        $progress = ModuleProgress::firstOrCreate(
            ['user_id' => $user->id, 'edu_module_id' => $module->id],
            ['completed_at' => now()],
        );

        return response()->json(['data' => [
            'slug' => $module->slug,
            'completed_at' => $progress->completed_at->toIso8601String(),
            'modules_completed' => $this->completedIds($user)->count(),
        ]]);
    }

    /** Ids of published modules the user finished; null for guests. */
    private function completedIds(?User $user)
    {
        if (! $user) {
            return null;
        }

        return ModuleProgress::where('user_id', $user->id)
            ->whereIn('edu_module_id', EduModule::where('is_published', true)->select('id'))
            ->pluck('edu_module_id');
    }
}
