<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ✅ استيراد الكونترولرات
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\ApartmentController; 
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OtpController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ========================================================================
// 🔓 1. Public Routes (متاحة للجميع - ضيوف)
// ========================================================================
Route::post('/otp/send', [OtpController::class, 'sendOtp']);
Route::post('/otp/verify', [OtpController::class, 'verifyOtp']);

// المصادقة
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// التصفح والبحث (يدعم الفلترة)
Route::get('/apartments/search', [ApartmentController::class, 'index']);


// ========================================================================
// 🔐 2. Protected Routes (يجب تسجيل الدخول - User/Owner)
// ========================================================================
Route::middleware('auth:sanctum')->group(function () {

    // 👤 --- User & Profile ---
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/update', [AuthController::class, 'updateProfile']);
    
    // 🔔 --- Notifications (FCM Token) ---
    // هذا الرابط ضروري لاستقبال التوكن من الموبايل لإرسال الإشعارات
    Route::post('/update-fcm-token', [AuthController::class, 'updateFcmToken']);


    // ❤️ --- Favorites (المفضلة) ---
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle']);
    Route::get('/favorites', [FavoriteController::class, 'index']);


    // ⭐ --- Ratings (التقييمات) ---
    Route::post('/ratings', [RatingController::class, 'store']);


    // 🏠 --- Apartments (Owner Actions - للمالك فقط) ---
    Route::post('/apartments', [ApartmentController::class, 'store']); // إضافة عقار جديد
    Route::get('/owner/properties', [ApartmentController::class, 'myProperties']); // عرض عقاراتي
    Route::delete('/apartments/{id}', [ApartmentController::class, 'destroy']); // حذف عقار


    // 📅 --- Bookings (Renter Actions - المستأجر أو المالك المسافر) ---
    Route::get('/my-bookings', [BookingController::class, 'myBookings']); // عرض رحلاتي
    Route::post('/bookings', [BookingController::class, 'store']);        // إنشاء حجز جديد (Pending تلقائي)
    Route::put('/bookings/{id}', [BookingController::class, 'update']);   // تعديل الحجز (يعود لـ Pending)
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy']); // إلغاء الحجز


    // 📅 --- Bookings (Owner Actions - إدارة الطلبات الواردة) ---
    Route::get('/owner/bookings', [BookingController::class, 'ownerBookings']); // عرض الطلبات الواردة
    
    // ✅ هذا الرابط هو المسؤول عن موافقة المالك أو رفضه (ويرسل الإشعار تلقائياً)
    Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']); 


    // 💳 --- Payments (الدفع) ---
    Route::post('/payment/process', [PaymentController::class, 'processPayment']);


    // 💬 --- Chat (المحادثات) ---
    Route::post('/chat/send', [ChatController::class, 'sendMessage']);
    Route::get('/chat/messages/{userId}', [ChatController::class, 'getMessages']);
    Route::get('/chat/conversations', [ChatController::class, 'getConversations']);

});


// ========================================================================
// 🛡️ 3. Admin Routes (للمشرفين فقط - Role: Admin)
// ========================================================================
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    
    // 👥 إحصائيات وإدارة المستخدمين
    Route::get('/admin/users', [AdminController::class, 'allUsers']); 

    // 🔸 طلبات توثيق الملاك (Owners Approval)
    Route::get('/admin/owners/pending', [AdminController::class, 'pendingOwners']);
    Route::patch('/admin/owners/{id}/approve', [AdminController::class, 'approveOwner']);
    Route::match(['patch', 'delete'], '/admin/owners/{id}/reject', [AdminController::class, 'rejectOwner']);

    // 🔸 طلبات توثيق المستأجرين (Renters Approval)
    Route::get('/admin/renters/pending', [AdminController::class, 'pendingRenters']);
    Route::patch('/admin/renters/{id}/approve', [AdminController::class, 'approveRenter']);
    // ✅ تم التعديل إلى PATCH لأنك في الكنترولر تقوم بتحديث الحالة وليس الحذف
    Route::match(['patch', 'delete'], '/admin/renters/{id}/reject', [AdminController::class, 'rejectRenter']);
    // 🏢 الموافقة على الشقق (Apartments Approval)
    Route::get('/admin/apartments', [AdminController::class, 'allApartments']); // كل الشقق
    Route::get('/admin/apartments/pending', [AdminController::class, 'pendingApartments']); // المعلقة
    Route::patch('/admin/apartments/{id}/approve', [AdminController::class, 'approveApartment']); // موافقة
    // ✅ هنا DELETE صحيح لأنك في الكنترولر تقوم بحذف الشقة
    Route::delete('/admin/apartments/{id}/reject', [AdminController::class, 'rejectApartment']); 

    // 📅 تقارير الحجوزات
    Route::get('/admin/bookings', [AdminController::class, 'allBookings']);
    
    Route::delete('/admin/users/{id}', [App\Http\Controllers\AdminController::class, 'deleteUser']);

});