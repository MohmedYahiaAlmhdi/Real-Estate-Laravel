<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;

// 🔓 Public Routes (متاحة للجميع)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// 🔐 Protected Routes (يجب أن يكون مسجلاً للدخول)
Route::middleware('auth:sanctum')->group(function () {
    
    // تسجيل الخروج
    Route::post('/logout', [AuthController::class, 'logout']);

    // 👇👇👇 هذا هو السطر الجديد الذي تحتاجه 👇👇👇
    // نستخدم POST لأننا نرفع صورة (Multipart)
    Route::post('/user/update', [AuthController::class, 'updateProfile']);
    // 👆👆👆

    // جلب بيانات المستخدم الحالي
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});

// 🛡️ Admin Routes (للمشرفين فقط)
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    
    // ✅ جلب كل المستخدمين
    Route::get('/admin/users', [AdminController::class, 'allUsers']); 

    // ---------------------------------------------------
    // Owners pending
    Route::get('/admin/owners/pending', [AdminController::class, 'pendingOwners']);
    Route::patch('/admin/owners/{id}/approve', [AdminController::class, 'approveOwner']);
    Route::patch('/admin/owners/{id}/reject', [AdminController::class, 'rejectOwner']);

    // Renters pending
    Route::get('/admin/renters/pending', [AdminController::class, 'pendingRenters']);
    Route::patch('/admin/renters/{id}/approve', [AdminController::class, 'approveRenter']);
    Route::patch('/admin/renters/{id}/reject', [AdminController::class, 'rejectRenter']);
});
