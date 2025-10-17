<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('api')->group(function () {
    Route::get('/test', fn() => response()->json(['message'=>'testt']));
    
    // Dashboard API routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/kpis', [\App\Http\Controllers\Api\DashboardController::class, 'getKPIs']);
        Route::get('/analytics', [\App\Http\Controllers\Api\DashboardController::class, 'getUsageAnalytics']);
        Route::get('/service-performance', [\App\Http\Controllers\Api\DashboardController::class, 'getServicePerformance']);
        Route::get('/office-activity', [\App\Http\Controllers\Api\DashboardController::class, 'getOfficeActivity']);
        Route::get('/recent-logs', [\App\Http\Controllers\Api\DashboardController::class, 'getRecentLogs']);
    });
    
    // Service Catalog API routes (Consumer side - HU001°)
    Route::prefix('catalog')->group(function () {
        Route::get('/filters', [\App\Http\Controllers\Api\ServiceCatalogController::class, 'getAvailableFilters']);
        Route::get('/services', [\App\Http\Controllers\Api\ServiceCatalogController::class, 'getServiceCatalog']);
        Route::get('/services/{id}', [\App\Http\Controllers\Api\ServiceCatalogController::class, 'getServiceDetails']);
        Route::post('/load-mock-services', [\App\Http\Controllers\Api\ServiceCatalogController::class, 'loadMockServices']);
    });
    
    // PHASE 1: Service Requests (Publisher side - HU001)
    Route::prefix('service-requests')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ServiceRequestController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\ServiceRequestController::class, 'store']);
        Route::get('/{id}', [\App\Http\Controllers\Api\ServiceRequestController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\Api\ServiceRequestController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\Api\ServiceRequestController::class, 'destroy']);
    });
    
    // PHASE 2: Service Approval (Admin side - HU001_ADMIN)
    Route::prefix('admin/service-approvals')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'index']);
        Route::get('/pending-count', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'getPendingCount']);
        Route::get('/{id}', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'show']);
        Route::post('/{id}/approve', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'approve']);
        Route::post('/{id}/reject', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'reject']);
        Route::post('/{id}/request-modifications', [\App\Http\Controllers\Api\ServiceApprovalController::class, 'requestModifications']);
    });
    
    // PHASE 3: Service Management and Publication (Publisher side - Enhanced Services)
    Route::prefix('services')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'index']); // List approved services ready for publication
        Route::get('/{id}', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'update']); // Configure and publish service
        Route::post('/{id}/publish', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'publish']); // Publish to consumers
        Route::post('/{id}/unpublish', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'unpublish']);
        Route::post('/{id}/versions', [\App\Http\Controllers\Api\ServiceRegistrationController::class, 'createVersion']);
    });
});

// Vue.js SPA route - serve the admin frontend for all admin paths
Route::get('/admin/{any}', function () {
    return response()->file(public_path('admin.html'));
})->where('any', '.*');

Route::get('/admin', function () {
    return response()->file(public_path('admin.html'));
});
