<?php

namespace App\Helpers;

use App\Events\NotificationEvent;
use App\Helpers\DecryptHelper;
use App\Models\Notification;
use App\Models\Tasks;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;

class NotificationHelper
{
    public static function sendNotification($users = [], $message = "", $link = "#!", $title = "Notification", $type = "Task Assigned", $platform = ['web', 'mobile', 'browser'],$notificationData = [])
    {

        if (empty($users))
            return "At least 1 User required for sending notification";

        if (empty($message))
            return "Message required ¬";
        $data = [];

        $title = ucfirst($title);
        $time = now()->format("d-M-y h:i");
        foreach ($users as $key => $user) {
            $data["notify_to"] = $user;
            $data["data"] = json_encode(["title" => $title, "message" => $message]);
            $data["type"] = $type;
            $data["link"] = $link;
            $id = Notification::insertGetId($data);
            if (in_array('web', $platform)) {
                try {
                    event(new NotificationEvent($user, $title, $message, $link, $time, $id));
                } catch (\Exception $err) {
                    Log::info($err);
                }
            }
        }

        if (in_array('browser', $platform)) {
            self::webNotification($users, $title, $message, $link);
        }

        if (in_array('mobile', $platform)) {
            self::mobileNotification($users, $title, $message,$notificationData);
        }

        //Notification::insert($data);

        return true;

    }

    public static function sendTaskNotification(Tasks $task, $message = "", $title = "Notification", $isSelf = true)
    {
        $authId = Auth::id();
        $previousNotificationUser[] = $task->responsible_person;
        $previousNotificationUser[] = $task->created_by;
        $parentTask = true;
        if (!empty($task->parent_task))
            $parentTask = false;

        $participants = $task->task_participants->pluck("user_id")->toArray() ?? [];
        $observers = $task->task_observers->pluck("user_id")->toArray() ?? [];


        $link = "/task?taskId=" . $task->id;
//        if (!$parentTask)
//            $link = "sub-task?subtaskId=" . $task->id;


        $allUsers = array_unique(array_merge_recursive($previousNotificationUser, $participants, $observers));
        if ($isSelf === false)
            foreach ($allUsers as $key => $value)
                if ($authId == $value)
                    unset($allUsers[$key]);


        return self::sendNotification($allUsers, $message, $link, $title);

    }

    public static function webNotification($users, $title, $message, $link)
    {
        try {
            if (empty($users)) {
                $player_ids = User::whereNotNull('player_id')->pluck('player_id')->all();
            } else {
                $player_ids = User::whereNotNull('player_id')->whereIn('id', $users)->pluck('player_id')->all();
            }

            self::oneSignalPostApi($player_ids,$title, $message, $link);
        } catch (\Exception $e) {
            Log::info($e);
        }
    }


    public static function oneSignalPostApi($player_ids,$title, $message, $link){


        foreach($player_ids as $playerId){
            if (!empty($playerId)) {
                $playerIdDataArray = explode("___//",$playerId);
                $playerId = $playerIdDataArray[0];
                $secKeyVar = $playerIdDataArray[1] ?? null;
                if(!$secKeyVar) continue;


//                $params = [];
//                $params['include_player_ids'] = [$playerId];
//                $contents = ["en" => $title . "\n" . $message,];
//                $params['contents'] = $contents;
//                $params['url'] = $link;
                try{
//                    config(["onesignal.rest_api_key" => DecryptHelper::decryptdata(env("ONESIGNAL_REST_API_KEY_".$secKeyVar))]);
//                    OneSignal::sendNotificationCustom($params);
                    Log::info("sending notification of account sec ".DecryptHelper::decryptdata(env("ONESIGNAL_REST_API_KEY_".$secKeyVar))." app id ".DecryptHelper::decryptdata(env("ONESIGNAL_APP_ID_".$secKeyVar)));
                    $response = Http::withHeaders([
                        'Authorization' => 'Basic ' . DecryptHelper::decryptdata(env("ONESIGNAL_REST_API_KEY_".$secKeyVar)),
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])->post('https://api.onesignal.com/notifications', [
                        'app_id' => DecryptHelper::decryptdata(env("ONESIGNAL_APP_ID_".$secKeyVar)),
                        'include_player_ids' => [$playerId],
                        'contents' => [
                            'en' => $title . "\n" . $message,
                        ],
                        'url' => $link,
                    ]);
                }catch(\Exception $e){
                    \Illuminate\Support\Facades\Log::info("Unable to send notification line 113 to web due to ".$e->getMessage()." on line ".$e->getLine());
                }

            }
        }

    }

    private static function mobileNotification($users, $title, $message,$notificationData = [])
    {
        try {
            if (empty($users)) {
                $FcmToken = User::whereNotNull('device_token')
                    ->pluck('device_token')->all();
            } else {
                $FcmToken = User::whereNotNull('device_token')->whereIn('id', $users)->pluck('device_token')->all();
            }

            if(!empty($FcmToken)){

                $firebase = (new Factory)
                    ->withServiceAccount(config_path('firebase_credentials.json'));
                $messaging = $firebase->createMessaging();

                $message = CloudMessage::fromArray([
                    'notification' => [
                        'title' => strip_tags($title),
                        'body' => strip_tags($message),
                    ],
                    'data' => $notificationData,
                    'token' => $FcmToken[0]
                ]);

                $messaging->send($message);
            }

//

//            $body = $message;
//            $url = 'https://fcm.googleapis.com/fcm/send';
//            $FcmToken = [];
//
//            if (empty($users)) {
//                $FcmToken = User::whereNotNull('device_token')
//                    ->pluck('device_token')->all();
//            } else {
//                $FcmToken = User::whereNotNull('device_token')->whereIn('id', $users)->pluck('device_token')->all();
//            }
//
//
//            $serverKey = DecryptHelper::decryptdata(env('FCM_SERVER_KEY'));
//
//            $data = [
//                "registration_ids" => $FcmToken,
//                "notification" => [
//                    "title" => $title,
//                    "body" => $body,
//                ],
//                "data" => []
//            ];
//            $headers = [
//                'Authorization:key=' . $serverKey,
//                'Content-Type: application/json',
//            ];
//
//            try {
//                $response = Http::withHeaders($headers)
//                    ->withOptions([
//                        'verify' => false, // Disabling SSL certificate verification temporarily
//                    ])
//                    ->post($url, $data)->json();
//
//            } catch (\Exception $err) {
//                Log::info($err);
//            }

        } catch (\Exception $e) {
            Log::info($e);
        }


    }


}
