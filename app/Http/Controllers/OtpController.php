<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OtpController extends Controller
{
    public function sendOtp(Request $request) {
        $request->validate([
            'phone' => 'required',
            'email' => 'required|email'
        ]);

        $code = rand(1000, 9999);
        $expiresAt = Carbon::now()->addMinutes(5);

        DB::table('otps')->updateOrInsert(
            ['phone' => $request->phone],
            ['code' => $code, 'expires_at' => $expiresAt, 'created_at' => now()]
        );

        Mail::raw("كود التحقق الخاص بك هو: $code", function ($message) use ($request) {
            $message->to($request->email)->subject('رمز تفعيل الحساب');
        });

        return response()->json(['status' => true, 'message' => 'تم إرسال الكود']);
    }

    public function verifyOtp(Request $request) {
        $request->validate([
            'phone' => 'required',
            'code' => 'required'
        ]);

        $otp = DB::table('otps')
            ->where('phone', $request->phone)
            ->where('code', $request->code)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if ($otp) {
            return response()->json(['status' => true, 'message' => 'الكود صحيح']);
        }

        return response()->json(['status' => false, 'message' => 'كود التحقق غير صحيح أو انتهت صلاحيته'], 400);
    }
}