<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Rating;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'booking_id'   => 'required|exists:bookings,id',
            'rating'       => 'required|integer|min:1|max:5',
            'comment'      => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        
        $booking = Booking::findOrFail($request->booking_id);

        $apartmentId = $booking->apartment_id;

        
        if ($booking->user_id !== $user->id) {
            return response()->json(['status' => false, 'message' => 'هذا الحجز لا يخصك'], 403);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['status' => false, 'message' => 'لا يمكن تقييم حجز غير مكتمل'], 400);
        }

        if (Rating::where('booking_id', $booking->id)->exists()) {
            return response()->json(['status' => false, 'message' => 'لقد قمت بتقييم هذا الحجز مسبقاً'], 400);
        }

        return DB::transaction(function () use ($request, $user, $booking, $apartmentId) {
            
            $ratingEntry = Rating::create([
                'user_id'      => $user->id,
                'apartment_id' => $apartmentId,
                'booking_id'   => $booking->id,
                'rating'       => $request->rating,
                'comment'      => $request->comment,
            ]);

            $avgRating = Rating::where('apartment_id', $apartmentId)->avg('rating');

            $apartment = Apartment::find($apartmentId);
            if ($apartment) {
                $apartment->rating = round($avgRating, 1);
                $apartment->save();
            }

            return response()->json([
                'status'  => true,
                'message' => 'تم حفظ التقييم بنجاح',
                'data'    => $apartment
            ], 201);
        });
    }
}