<?php

namespace App\Jobs;

use App\Services\NotificationService;
use App\Models\UserFcmToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendFcmBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $title;
    protected $message;
    protected $type;
    protected $customBodyFields;
    protected $sendToAll;
    protected $userIds;

    public function __construct($title, $message, $type = 'default', $customBodyFields = [], $sendToAll = false, $userIds = [])
    {
        $this->title = $title;
        $this->message = $message;
        $this->type = $type;
        $this->customBodyFields = $customBodyFields;
        $this->sendToAll = $sendToAll;
        $this->userIds = $userIds;
    }

    public function handle()
    {
        Log::info("🔔 SendFcmBatchJob started");

        if ($this->sendToAll) {
            // send via topic
            NotificationService::sendFcmNotification(
                [],
                $this->title,
                $this->message,
                $this->type,
                $this->customBodyFields,
                true
            );
        } else {
            // send only to selected users in chunks
            UserFcmToken::with('user')
                ->whereIn('user_id', $this->userIds)
                ->whereHas('user', fn($q) => $q->where('notification', 1))
                ->chunk(500, function ($tokens) {
                    $ids = $tokens->pluck('fcm_token')->toArray();
                    NotificationService::sendFcmNotification(
                        $ids,
                        $this->title,
                        $this->message,
                        $this->type,
                        $this->customBodyFields,
                        false
                    );
                });
        }

        Log::info("✅ SendFcmBatchJob finished");
    }
}
