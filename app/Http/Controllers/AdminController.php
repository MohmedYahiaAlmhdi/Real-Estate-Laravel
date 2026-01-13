<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Apartment;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\FCMService;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    protected $fcmService;

    public function __construct(FCMService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    public function pendingOwners()
    {
        $owners = User::where('role', 'owner')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $owners
        ], 200);
    }

    public function approveOwner($id)
    {
        $owner = User::where('id', $id)->where('role', 'owner')->first();

        if (!$owner) {
            return response()->json(['status' => false, 'message' => 'Owner not found'], 404);
        }

        $owner->status = 'approved';
        $owner->save();

        if ($owner->fcm_token) {
            $this->fcmService->sendNotification(
                $owner->fcm_token,
                "تم تفعيل حسابك بنجاح! 🎉",
                "تهانينا، يمكنك الآن البدء بإضافة عقاراتك في التطبيق.",
                [
                    'action' => 'account_approved',
                    'role' => 'owner',
                    'status' => 'approved',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        }

        return response()->json(['status' => true, 'message' => 'Owner approved successfully'], 200);
    }

    public function rejectOwner($id)
    {
        $owner = User::where('id', $id)->where('role', 'owner')->first();

        if (!$owner) {
            return response()->json(['status' => false, 'message' => 'Owner not found'], 404);
        }

        $owner->status = 'rejected';
        $owner->save();

        if ($owner->fcm_token) {
            $this->fcmService->sendNotification(
                $owner->fcm_token,
                "عذراً، لم يتم قبول طلبك ❌",
                "يرجى مراجعة الإدارة أو التأكد من بياناتك.",
                [
                    'action' => 'account_rejected',
                    'role' => 'owner',
                    'status' => 'rejected',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        }

        return response()->json(['status' => true, 'message' => 'Owner rejected successfully'], 200);
    }

    public function pendingRenters()
    {
        $renters = User::where('role', 'renter')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $renters
        ], 200);
    }

    public function approveRenter($id)
    {
        $renter = User::where('id', $id)->where('role', 'renter')->first();

        if (!$renter) {
            return response()->json(['status' => false, 'message' => 'Renter not found'], 404);
        }

        $renter->status = 'approved';
        $renter->save();

        if ($renter->fcm_token) {
            $this->fcmService->sendNotification(
                $renter->fcm_token,
                "تم تفعيل حسابك بنجاح! 🎉",
                "أهلاً بك في Elite، يمكنك الآن حجز عقارك المفضل.",
                [
                    'action' => 'account_approved',
                    'role' => 'renter',
                    'status' => 'approved',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        }

        return response()->json(['status' => true, 'message' => 'Renter approved successfully'], 200);
    }

    public function rejectRenter($id)
    {
        $renter = User::where('id', $id)->where('role', 'renter')->first();

        if (!$renter) {
            return response()->json(['status' => false, 'message' => 'Renter not found'], 404);
        }

        $renter->status = 'rejected';
        $renter->save();

        if ($renter->fcm_token) {
            $this->fcmService->sendNotification(
                $renter->fcm_token,
                "عذراً، لم يتم قبول طلبك ❌",
                "لم نتمكن من تفعيل حسابك كمستأجر حالياً.",
                [
                    'action' => 'account_rejected',
                    'role' => 'renter',
                    'status' => 'rejected',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        }

        return response()->json(['status' => true, 'message' => 'Renter rejected successfully'], 200);
    }

    public function allUsers()
    {
        $users = User::all();
        return response()->json(['status' => true, 'data' => $users], 200);
    }

    public function deleteUser($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'المستخدم غير موجود'
            ], 404);
        }

        try {
            if ($user->role == 'owner') {
                $apartments = Apartment::where('owner_id', $user->id)->get();
                
                foreach ($apartments as $apartment) {
                    Booking::where('apartment_id', $apartment->id)->delete();
                    
                    if ($apartment->image) {
                        Storage::disk('public')->delete($apartment->image);
                    }
                    
                    $apartment->delete();
                }
            }

            Booking::where('user_id', $user->id)->delete();

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->delete();

            return response()->json([
                'status' => true,
                'message' => 'تم حذف المستخدم وجميع بياناته بنجاح'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()
            ], 500);
        }
    }

    public function allApartments()
    {
        $apartments = Apartment::with('owner')->latest()->get();
        return response()->json(['status' => true, 'data' => $apartments]);
    }

    public function pendingApartments()
    {
        $apartments = Apartment::where('is_approved', 0)->with('owner')->latest()->get();
        return response()->json(['status' => true, 'data' => $apartments]);
    }

    public function approveApartment($id)
    {
        $apartment = Apartment::find($id);
        if (!$apartment) return response()->json(['status' => false, 'message' => 'Apartment not found'], 404);
        $apartment->update(['is_approved' => 1]);
        return response()->json(['status' => true, 'message' => 'Apartment approved successfully']);
    }

    public function rejectApartment($id)
    {
        $apartment = Apartment::find($id);
        if (!$apartment) return response()->json(['status' => false, 'message' => 'Apartment not found'], 404);
        
        if ($apartment->image) {
            Storage::disk('public')->delete($apartment->image);
        }

        Booking::where('apartment_id', $apartment->id)->delete();
        
        $apartment->delete();
        return response()->json(['status' => true, 'message' => 'Apartment rejected and deleted successfully']);
    }

    public function allBookings()
    {
        $bookings = Booking::with(['user', 'apartment'])->latest()->get();
        return response()->json(['status' => true, 'data' => $bookings]);
    }
}