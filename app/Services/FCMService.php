<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\AndroidConfig;
use Illuminate\Support\Facades\Log;

class FCMService
{
    protected $messaging;

    public function __construct()
    {
        $relativePath = env('FIREBASE_CREDENTIALS');

        if (!$relativePath) {
            throw new \Exception('FIREBASE_CREDENTIALS is not set in .env file');
        }

        $credentialsPath = base_path($relativePath);

        if (!file_exists($credentialsPath)) {
             throw new \Exception("Firebase credentials file not found at: " . $credentialsPath);
        }

        $factory = (new Factory)->withServiceAccount($credentialsPath);
        $this->messaging = $factory->createMessaging();
    }

    public function sendNotification($token, $title, $body, $data = [])
    {
        $notification = Notification::create($title, $body);

        $androidConfig = AndroidConfig::fromArray([
            'priority' => 'high',
            'notification' => [
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'sound' => 'default',
            ],
        ]);

        $message = CloudMessage::withTarget('token', $token)
            ->withNotification($notification)
            ->withAndroidConfig($androidConfig)
            ->withData($data);

        try {
            $this->messaging->send($message);
            Log::info("✅ FCM Sent Successfully to token: " . substr($token, 0, 10) . "...");
            return true;
        } catch (\Throwable $e) {
            Log::error('❌ FCM Send Error: ' . $e->getMessage());
            return false;
        }
    }
}