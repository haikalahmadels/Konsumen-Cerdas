<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\AssessmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommunityReportController;
use App\Http\Controllers\Api\V1\ComplaintDraftController;
use App\Http\Controllers\Api\V1\ComplaintLetterController;
use App\Http\Controllers\Api\V1\ComplaintTemplateController;
use App\Http\Controllers\Api\V1\EduModuleController;
use App\Http\Controllers\Api\V1\MasterController;
use App\Http\Controllers\Api\V1\ProgressController;
use App\Http\Controllers\Api\V1\ReviewAttemptController;
use App\Http\Controllers\Api\V1\RiskIndicatorController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\SusController;
use App\Http\Controllers\Api\V1\TestController;
use Illuminate\Support\Facades\Route;

// Mounted at /api/v1 (bootstrap/app.php).
Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::get('platforms', [MasterController::class, 'platforms']);
Route::get('product-categories', [MasterController::class, 'productCategories']);
Route::get('fraud-modes', [MasterController::class, 'fraudModes']);
Route::get('risk-indicators', [RiskIndicatorController::class, 'index']);
Route::post('assessments', [AssessmentController::class, 'store'])->middleware('throttle:assessments');
Route::get('assessments/{assessment:uuid}', [AssessmentController::class, 'show']);
Route::get('stats', [StatsController::class, 'public'])->middleware('throttle:60,1');
Route::get('modules', [EduModuleController::class, 'index']);
Route::get('modules/{slug}', [EduModuleController::class, 'show'])->middleware('pretest.done');
Route::post('review-attempts', [ReviewAttemptController::class, 'store'])->middleware(['pretest.done', 'throttle:30,1']);
Route::get('review-attempts/{reviewAttempt:uuid}', [ReviewAttemptController::class, 'show']);
Route::post('review-attempts/{reviewAttempt:uuid}/answers', [ReviewAttemptController::class, 'answer'])->middleware('throttle:60,1');
Route::get('complaint-templates', [ComplaintTemplateController::class, 'index']);
Route::post('complaint-letters/preview', [ComplaintLetterController::class, 'preview'])->middleware('throttle:60,1');
Route::post('complaint-letters/pdf', [ComplaintLetterController::class, 'pdf'])->middleware('throttle:10,1');

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('me/assessments', [AssessmentController::class, 'mine']);
    Route::post('modules/{slug}/complete', [EduModuleController::class, 'complete'])->middleware('pretest.done');
    Route::get('me/progress', [ProgressController::class, 'show']);
    Route::post('sus-responses', [SusController::class, 'store']);
    Route::post('tests/{type}/attempts', [TestController::class, 'start'])->whereIn('type', ['pre', 'post']);
    Route::post('test-attempts/{testAttempt}/submit', [TestController::class, 'submit']);
    Route::get('me/test-results', [TestController::class, 'results']);
    Route::apiResource('me/complaint-drafts', ComplaintDraftController::class)->middleware('throttle:60,1');
    Route::post('community-reports', [CommunityReportController::class, 'store']); // daily limit checked in the controller
    Route::get('me/community-reports', [CommunityReportController::class, 'mine']);

    // Admin endpoints (docs/API.md §12) are added here by each feature plan.
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // 'weights' must be registered before apiResource so it is not read as {risk_indicator}.
        Route::put('risk-indicators/weights', [Admin\RiskIndicatorController::class, 'updateWeights']);
        Route::apiResource('risk-indicators', Admin\RiskIndicatorController::class)->except('show');
        Route::post('risk-indicators/{riskIndicator}/options', [Admin\IndicatorOptionController::class, 'store']);
        Route::apiResource('indicator-options', Admin\IndicatorOptionController::class)->only(['update', 'destroy']);
        Route::apiResource('modules', Admin\EduModuleController::class)->except('show');
        Route::apiResource('questions', Admin\QuestionController::class)->except('show');
        Route::apiResource('review-cases', Admin\ReviewCaseController::class)->except('show');
        Route::apiResource('complaint-templates', Admin\ComplaintTemplateController::class)->except('show');
        // platforms, product-categories, fraud-modes (API.md 61–72) share one controller
        $masters = array_keys(Admin\MasterDataController::RESOURCES);
        Route::get('{master}', [Admin\MasterDataController::class, 'index'])->whereIn('master', $masters);
        Route::post('{master}', [Admin\MasterDataController::class, 'store'])->whereIn('master', $masters);
        Route::put('{master}/{id}', [Admin\MasterDataController::class, 'update'])->whereIn('master', $masters)->whereNumber('id');
        Route::delete('{master}/{id}', [Admin\MasterDataController::class, 'destroy'])->whereIn('master', $masters)->whereNumber('id');
        Route::get('community-reports', [Admin\ReportModerationController::class, 'index']);
        Route::patch('community-reports/{communityReport}', [Admin\ReportModerationController::class, 'update']);
        Route::get('exports/evaluation', [Admin\ExportController::class, 'evaluation']);
        Route::get('exports/items', [Admin\ExportController::class, 'items']);
        Route::get('stats', [Admin\StatsController::class, 'show']);
    });
});
