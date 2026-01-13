<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class ApartmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Apartment::query()
            ->where('is_approved', true)
            ->with('owner:id,first_name,last_name');

        $query->when($request->type && $request->type != 'all', function ($q) use ($request) {
            $q->where('type', $request->type);
        });

        $query->when($request->governorate && $request->governorate != 'الكل', function ($q) use ($request) {
            $q->where('governorate', $request->governorate);
        });

        $query->when($request->city && $request->city != 'الكل', function ($q) use ($request) {
            $q->where('city', $request->city);
        });

        $query->when($request->min_price, function ($q) use ($request) {
            $q->where('price', '>=', $request->min_price);
        });

        $query->when($request->max_price, function ($q) use ($request) {
            $q->where('price', '<=', $request->max_price);
        });

        $query->when($request->rooms, function ($q) use ($request) {
            $q->where('rooms_count', '>=', $request->rooms);
        });

        $query->when($request->facilities, function ($q) use ($request) {
            $facilities = explode(',', $request->facilities);
            foreach ($facilities as $facility) {
                $q->where('facilities', 'like', '%' . $facility . '%');
            }
        });

        $query->when($request->search, function ($q) use ($request) {
            $q->where(function ($q2) use ($request) {
                $term = '%' . $request->search . '%';
                $q2->where('title_ar', 'like', $term)
                   ->orWhere('title_en', 'like', $term)
                   ->orWhere('description_ar', 'like', $term)
                   ->orWhere('description_en', 'like', $term)
                   ->orWhere('facilities', 'like', $term);
            });
        });

        $apartments = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => true,
            'count' => $apartments->count(),
            'data' => $apartments
        ]);
    }

    public function myProperties(Request $request)
    {
        if ($request->user()->role !== 'owner') {
             return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $apartments = Apartment::where('owner_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $apartments
        ]);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['status' => false, 'message' => 'Only owners can add apartments'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title_en'       => 'required|string',
            'title_ar'       => 'nullable|string',
            'governorate'    => 'required|string',
            'city'           => 'required|string',
            'price'          => 'required|numeric',
            'rooms_count'    => 'required|integer',
            'description_en' => 'required|string',
            'description_ar' => 'nullable|string',
            'facilities'     => 'nullable|string',
            'image'          => 'required|image|mimes:jpeg,png,jpg,gif|max:4096',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 400);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('apartments', 'public');
        }

        $apartment = Apartment::create([
            'owner_id'       => $request->user()->id,
            'title_en'       => $request->title_en,
            'title_ar'       => $request->title_ar ?? $request->title_en,
            
            'type'           => $request->type ?? 'apartment',
            
            'governorate'    => $request->governorate,
            'city'           => $request->city,
            'price'          => $request->price,
            'rooms_count'    => $request->rooms_count,
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar ?? $request->description_en,
            'facilities'     => $request->facilities,
            'image'          => $imagePath,
            'is_approved'    => false,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Apartment added successfully',
            'data' => $apartment
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $apartment = Apartment::find($id);

        if (!$apartment) {
            return response()->json(['status' => false, 'message' => 'Apartment not found'], 404);
        }

        if ($apartment->owner_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized action'], 403);
        }

        if ($apartment->image && Storage::disk('public')->exists($apartment->image)) {
            Storage::disk('public')->delete($apartment->image);
        }

        $apartment->delete();

        return response()->json([
            'status' => true,
            'message' => 'Apartment deleted successfully'
        ]);
    }
}