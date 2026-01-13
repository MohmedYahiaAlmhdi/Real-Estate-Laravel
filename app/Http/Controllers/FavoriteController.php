<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function toggle(Request $request)
    {
        $request->validate(['apartment_id' => 'required|exists:apartments,id']);
        $user = $request->user();
        
        $toggle = $user->favorites()->toggle($request->apartment_id);

        return response()->json([
            'status' => true,
            'message' => count($toggle['attached']) > 0 ? 'Added to favorites' : 'Removed from favorites',
            'is_favorite' => count($toggle['attached']) > 0
        ]);
    }

    public function index(Request $request)
    {
        $favorites = $request->user()->favorites()->with('owner')->get();
        return response()->json(['status' => true, 'data' => $favorites]);
    }
}