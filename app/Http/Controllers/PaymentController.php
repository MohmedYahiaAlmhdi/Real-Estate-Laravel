<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function processPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:bookings,id',
            'card_number' => 'required|string|min:16',
            'expiry_date' => 'required|string',
            'cvv' => 'required|string|min:3',
            'holder_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        if (strpos($request->card_number, '4242') === 0) {
            
            $booking = Booking::find($request->booking_id);
            
            $booking->update([
                'payment_status' => 'paid',
                'status' => 'pending'
            ]);

            return response()->json([
                'status' => true,
                'message' => 'تم الدفع بنجاح وتأكيد الحجز ✅',
                'data' => $booking
            ]);

        } else {
            return response()->json([
                'status' => false,
                'message' => 'فشلت عملية الدفع: بطاقة غير صالحة (استخدم 4242 للتجربة) ❌'
            ], 402);
        }
    }
}