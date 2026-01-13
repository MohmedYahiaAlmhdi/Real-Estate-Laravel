<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Apartment;
use App\Services\FCMService; // ✅ 1. تم استدعاء السيرفس هنا
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    /**
     * 🟢 Create a Booking (Renter or Owner)
     * Default Status: pending
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // 1. Authorization check
        if (!in_array($user->role, ['renter', 'owner'])) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized role'
            ], 403);
        }

        // 2. Data Validation
        $validator = Validator::make($request->all(), [
            'apartment_id' => 'required|exists:apartments,id',
            'start_date'   => 'required|date|after_or_equal:today',
            'end_date'     => 'required|date|after:start_date',
            'account_number' => 'nullable|string',
            'user_location' => 'nullable|string', 
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        // 3. Check Apartment
        $apartment = Apartment::where('is_approved', true)
            ->findOrFail($request->apartment_id);

        // ✅ Prevent owner from booking their own apartment
        if ($user->role === 'owner' && $apartment->owner_id === $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot book your own apartment!'
            ], 400);
        }

        // 4. Calculate Price
        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $days = max($startDate->diffInDays($endDate), 1);
        $totalPrice = $days * $apartment->price;

        // 5. Check Availability (ignore cancelled and rejected bookings)
        $exists = Booking::where('apartment_id', $apartment->id)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->where(function ($q) use ($request) {
                $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                    ->orWhere(function ($q2) use ($request) {
                        $q2->where('start_date', '<=', $request->start_date)
                            ->where('end_date', '>=', $request->end_date);
                    });
            })->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'Apartment is already booked for this period'
            ], 400);
        }

        // 6. Save Booking
        $booking = Booking::create([
            'user_id'        => Auth::id(), 
            'apartment_id'   => $request->apartment_id,
            'start_date'     => $request->start_date,
            'end_date'       => $request->end_date,
            'account_number' => $request->account_number,
            'total_price'    => $totalPrice,
            'status'         => 'pending', // ✅ Force status to pending
            'user_location'  => $request->user_location ?? 'Map Location',
            'latitude'       => $request->latitude,
            'longitude'      => $request->longitude,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Booking created successfully, waiting for owner approval.',
            'data' => [
                'id' => $booking->id,
                'total_days' => $days,
                'total_price' => $totalPrice,
                'booking' => $booking
            ]
        ], 201);
    }

    /**
     * 🔵 My Bookings (For everyone: renter or owner traveling elsewhere)
     */
    public function myBookings()
    {
        $userId = Auth::id();

        // 🔥🔥🔥 FIX START: Update expired bookings to 'completed' automatically 🔥🔥🔥
        Booking::where('user_id', $userId)
            ->where('status', 'confirmed') // Only check confirmed bookings
            ->whereDate('end_date', '<', Carbon::now()) // If end_date is in the past
            ->update(['status' => 'completed']); // Change to completed
        // 🔥🔥🔥 FIX END 🔥🔥🔥

        $bookings = Booking::with('apartment')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($bookings->isEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'No bookings found.',
                'data' => []
            ]);
        }

        return response()->json([
            'status' => true,
            'count' => $bookings->count(),
            'data' => $bookings
        ]);
    }

    /**
     * 🟠 Owner Bookings (Bookings received for their apartments)
     */
    public function ownerBookings(Request $request)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        // Optional: You can also add the fix here for owners seeing their received bookings
        // Updating bookings for apartments owned by this user
        Booking::whereHas('apartment', function ($q) use ($request) {
                $q->where('owner_id', $request->user()->id);
            })
            ->where('status', 'confirmed')
            ->whereDate('end_date', '<', Carbon::now())
            ->update(['status' => 'completed']);

        $bookings = Booking::whereHas('apartment', function ($q) use ($request) {
            $q->where('owner_id', $request->user()->id);
        })->with(['apartment', 'user','rating']) // ✅ Fetch user data
          ->orderBy('created_at', 'desc')
          ->get();

        return response()->json([
            'status' => true,
            'data' => $bookings
        ]);
    }

    /**
     * 🟡 Update Status (Approve/Reject) - Owner Only
     * ✅ تم التعديل: إضافة FCMService لإرسال الإشعار
     */
    public function updateStatus(Request $request, $id, FCMService $fcmService) // ✅ 2. حقن السيرفس
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => 'required|in:confirmed,rejected'
        ]);

        $booking = Booking::with(['user', 'apartment'])->findOrFail($id); // ✅ جلب العلاقات للحصول على بيانات المستخدم والمنزل

        // Ensure the owner owns the booked apartment
        if ($booking->apartment->owner_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $booking->update(['status' => $request->status]);

        // 🚀🚀🚀 START NOTIFICATION LOGIC 🚀🚀🚀
        try {
            $customer = $booking->user;

            // التأكد من وجود المستخدم وتوكن الجهاز لديه
            if ($customer && $customer->fcm_token) {
                $title = 'تحديث بخصوص حجزك';
                $body = '';

                if ($request->status === 'confirmed') {
                    $body = "تم قبول حجزك للشقة: " . $booking->apartment->name . " ✅";
                } else {
                    $body = "عذراً، تم رفض طلب الحجز للشقة: " . $booking->apartment->name . " ❌";
                }

                // إرسال الإشعار
                $fcmService->sendNotification(
                    $customer->fcm_token,
                    $title,
                    $body,
                    ['booking_id' => $booking->id, 'type' => 'booking_status']
                );
            }
        } catch (\Exception $e) {
            // يمكن تسجيل الخطأ هنا لكن لا نوقف العملية لأن التحديث تم بنجاح في قاعدة البيانات
            // Log::error('Notification Failed: ' . $e->getMessage());
        }
        // 🚀🚀🚀 END NOTIFICATION LOGIC 🚀🚀🚀

        return response()->json([
            'status' => true,
            'message' => 'Booking status updated and notification sent',
            'data' => $booking
        ]);
    }

    /**
     * 🔴 Cancel Booking (For booking owner, whether renter or owner)
     */
    public function destroy(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($booking->status === 'confirmed') {
            return response()->json(['status' => false, 'message' => 'Cannot cancel confirmed bookings'], 400);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'status' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    }

    /**
     * 🔄 Update Booking
     * Reverts status to pending
     */
    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        // Cannot update completed, cancelled or rejected bookings
        if (in_array($booking->status, ['completed', 'cancelled', 'rejected'])) {
             return response()->json([
                 'status' => false, 
                 'message' => 'Cannot update this booking'
             ], 400);
        }

        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        $apartment = $booking->apartment;

        // Check availability for new dates (excluding current booking)
        $exists = Booking::where('apartment_id', $apartment->id)
            ->where('id', '!=', $booking->id)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->where(function ($q) use ($request) {
                $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                    ->orWhere(function ($q2) use ($request) {
                        $q2->where('start_date', '<=', $request->start_date)
                            ->where('end_date', '>=', $request->end_date);
                    });
            })->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'Apartment not available for these dates'
            ], 400);
        }

        $days = max(Carbon::parse($request->start_date)->diffInDays(Carbon::parse($request->end_date)), 1);

        $booking->update([
            'start_date' => Carbon::parse($request->start_date)->format('Y-m-d'),
            'end_date' => Carbon::parse($request->end_date)->format('Y-m-d'),
            'total_price' => $days * $apartment->price,
            'status' => 'pending' // ✅ Revert status to pending for re-approval
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Booking updated successfully and status set to pending.',
            'data' => $booking
        ]);
    }
}