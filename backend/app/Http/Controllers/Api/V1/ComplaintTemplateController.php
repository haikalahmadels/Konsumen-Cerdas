<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintTemplateController extends Controller
{
    public function index(Request $request, ComplaintLetterService $svc): JsonResponse
    {
        $request->validate(['target' => ['nullable', Rule::in(ComplaintTemplate::TARGETS)]]);
        $templates = ComplaintTemplate::active()
            ->when($request->filled('target'), fn ($q) => $q->where('target', $request->query('target')))
            ->orderBy('id')->get();

        return response()->json(['data' => $templates->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'target' => $t->target,
            'placeholders' => $svc->placeholders($t->body), 'legal_basis' => $t->legal_basis,
        ])]);
    }
}
