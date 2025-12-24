<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * جلب كل الـ owners بحالة pending
     */
    public function pendingOwners()
    {
        $owners = User::where('role', 'owner')
            ->where('status', 'pending')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $owners
        ], 200);
    }

    /**
     * الموافقة على owner
     */
    public function approveOwner($id)
    {
        $owner = User::where('id', $id)
            ->where('role', 'owner')
            ->first();

        if (!$owner) {
            return response()->json([
                'status' => false,
                'message' => 'Owner not found'
            ], 404);
        }

        $owner->status = 'approved';
        $owner->save();

        return response()->json([
            'status' => true,
            'message' => 'Owner approved successfully'
        ], 200);
    }

    /**
     * رفض owner
     */
    public function rejectOwner($id)
    {
        $owner = User::where('id', $id)
            ->where('role', 'owner')
            ->first();

        if (!$owner) {
            return response()->json([
                'status' => false,
                'message' => 'Owner not found'
            ], 404);
        }

        $owner->status = 'rejected';
        $owner->save();

        return response()->json([
            'status' => true,
            'message' => 'Owner rejected successfully'
        ], 200);
    }

    /**
     * جلب كل الـ renters بحالة pending
     */
    public function pendingRenters()
    {
        $renters = User::where('role', 'renter')
            ->where('status', 'pending')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $renters
        ], 200);
    }

    /**
     * الموافقة على renter
     */
    public function approveRenter($id)
    {
        $renter = User::where('id', $id)
            ->where('role', 'renter')
            ->first();

        if (!$renter) {
            return response()->json([
                'status' => false,
                'message' => 'Renter not found'
            ], 404);
        }

        $renter->status = 'approved';
        $renter->save();

        return response()->json([
            'status' => true,
            'message' => 'Renter approved successfully'
        ], 200);
    }

    /**
     * رفض renter
     */
    public function rejectRenter($id)
    {
        $renter = User::where('id', $id)
            ->where('role', 'renter')
            ->first();

        if (!$renter) {
            return response()->json([
                'status' => false,
                'message' => 'Renter not found'
            ], 404);
        }

        $renter->status = 'rejected';
        $renter->save();

        return response()->json([
            'status' => true,
            'message' => 'Renter rejected successfully'
        ], 200);
    }

      /**
     * جلب كل المستخدمين (للوحة التحكم)
     */
    public function allUsers()
    {
        // جلب جميع المستخدمين
        $users = User::all();

        return response()->json([
            'status' => true,
            'data' => $users
        ], 200);
    }
}
