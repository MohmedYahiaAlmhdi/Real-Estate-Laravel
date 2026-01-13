<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'message' => 'required|string',
        ]);

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
        ]);

        return response()->json(['status' => true, 'data' => $message]);
    }

    public function getMessages(Request $request, $userId)
    {
        $myId = $request->user()->id;

        Message::where('sender_id', $userId)
            ->where('receiver_id', $myId)
            ->update(['is_read' => true]);

        $messages = Message::where(function ($q) use ($myId, $userId) {
            $q->where('sender_id', $myId)->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($myId, $userId) {
            $q->where('sender_id', $userId)->where('receiver_id', $myId);
        })->orderBy('created_at', 'asc')
          ->get();

        return response()->json(['status' => true, 'data' => $messages]);
    }


    public function getConversations(Request $request)
    {
        $myId = $request->user()->id;

        $sentIds = Message::where('sender_id', $myId)->pluck('receiver_id')->toArray();
        $receivedIds = Message::where('receiver_id', $myId)->pluck('sender_id')->toArray();
        
        $allUserIds = array_unique(array_merge($sentIds, $receivedIds));

        if (empty($allUserIds)) {
            return response()->json(['status' => true, 'data' => []]);
        }

        $users = User::whereIn('id', $allUserIds)->get();

        $conversations = $users->map(function($user) use ($myId) {
            $lastMessage = Message::where(function($q) use ($myId, $user) {
                $q->where('sender_id', $myId)->where('receiver_id', $user->id);
            })->orWhere(function($q) use ($myId, $user) {
                $q->where('sender_id', $user->id)->where('receiver_id', $myId);
            })->orderBy('created_at', 'desc')->first();

            if ($lastMessage) {
                return [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'profile_photo_path' => $user->profile_photo_path,
                    'message' => $lastMessage->message,
                    'created_at' => $lastMessage->created_at,
                    'is_read' => $lastMessage->is_read,
                    'sender_id' => $lastMessage->sender_id,
                ];
            }
            return null;
        })
        ->filter()
        ->sortByDesc('created_at')
        ->values();

        return response()->json(['status' => true, 'data' => $conversations]);
    }
}
