<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DashboardController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/*Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});*/


Route::get('users', [UserController::class, 'getAllUsers']); // GET /api/users
Route::post('users', [UserController::class, 'store']); // POST /api/users
Route::get('users/{id}', [UserController::class, 'show']); // GET /api/users/{id}
Route::put('users/{id}', [UserController::class, 'update']); // PUT /api/users/{id}
Route::delete('users/{id}', [UserController::class, 'destroy']); // DELETE /api/users/{id}
Route::get('users/{id}/statistics', [UserController::class, 'userStats']);

// إرسال إيميل لمستخدم
Route::middleware(['api'])->group(function () {
Route::post('users/{id}/send-email',
    [\App\Http\Controllers\Api\UserController::class, 'sendEmailToUser']
);
});


    Route::apiResource('orders', OrderController::class);
Route::put('orders/{id}/status', [OrderController::class, 'updateStatus']);
 Route::get('orders/{id}/logs', [OrderController::class, 'orderLogs']);
 Route::get('orders/users-list', [OrderController::class, 'getUsersForOrder']);
Route::get('orders/stats', [OrderController::class, 'getOrderStatistics']);
Route::get('orders/search/{number}', [OrderController::class, 'search']);
Route::get('orders/user/{user_id}', [OrderController::class, 'userOrders']);

Route::apiResource('contacts', ContactController::class);
Route::get('notifications', [ContactController::class, 'getNotifications']);

Route::apiResource('admins', AdminController::class);
Route::get('/admins/for-status-change', [AdminController::class, 'getAdminsForStatusChange']);
Route::prefix('admins')->group(function () {
    Route::get('{admin}/roles', [AdminController::class, 'getRoles']);
    Route::post('{admin}/roles', [AdminController::class, 'attachRole']);
    Route::delete('{admin}/roles/{role}', [AdminController::class, 'detachRole']);
});

// الأدوار والصلاحيات
Route::apiResource('roles', RoleController::class);
Route::get('roles/{id}/permissions', [RoleController::class, 'permissions']);
Route::post('roles/check-slug', [RoleController::class, 'checkSlug']);
Route::get('roles/search', [RoleController::class, 'search']);
        Route::post('roles/{role}/assign-permissions', [RoleController::class, 'assignPermissions']);
        Route::post('roles/{id}/sync-permissions', [RoleController::class, 'syncPermissions']);
        Route::post('roles/{id}/detach-permissions', [RoleController::class, 'detachPermissions']);
        Route::get('roles/{id}/users', [RoleController::class, 'users']);
        Route::post('roles/bulk-delete', [RoleController::class, 'bulkDelete']);
        Route::post('roles/bulk-assign', [RoleController::class, 'bulkAssign']);

Route::apiResource('permissions', PermissionController::class);
//Route::post('roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
//Route::post('admins/{admin}/roles', [AdminController::class, 'syncRoles']);

// الداشبورد والإحصائيات
Route::get('dashboard/stats', [DashboardController::class, 'dashboardStats']);



