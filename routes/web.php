<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/**
 * ✅✅✅ الحل الجذري والنهائي لمشكلة الصور (CORS Fix) ✅✅✅
 * 
 * هذا الرابط يستقبل أي طلب يبدأ بـ /files/
 * ويقوم بقراءة الملف يدوياً وإرساله مع "تصريح الدخول" (CORS Header).
 */
Route::get('/files/{path}', function ($path) {
    
    // 1. تحديد مكان الملف داخل مجلد storage/app/public
    $filePath = storage_path('app/public/' . $path);

    // 2. فحص ما إذا كان الملف موجوداً
    if (!file_exists($filePath)) {
        /**
         * 🛑 تعديل هام جداً:
         * بدلاً من abort(404) التي تقطع الاتصال وتسبب مشاكل CORS،
         * نرجع رد 404 نظامي مع السماح للمتصفح بقراءته.
         */
        return response()->json(['error' => 'File not found'], 404)
            ->header('Access-Control-Allow-Origin', '*');
    }

    // 3. قراءة محتوى الملف ونوعه (Image/PDF/etc)
    $file = file_get_contents($filePath);
    $type = mime_content_type($filePath);

    // 4. إرسال الملف للمتصفح مع التصريح الأمني
    return response($file, 200)
        ->header('Content-Type', $type)
        ->header('Access-Control-Allow-Origin', '*'); // 🔓 المفتاح السحري

})->where('path', '.*'); // 👈 للسماح بقراءة الملفات داخل المجلدات الفرعية
