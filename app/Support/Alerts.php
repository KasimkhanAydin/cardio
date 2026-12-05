<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Оповещения о сбоях сборщиков: всегда в лог, и в Telegram, если он настроен.
 */
class Alerts
{
    public static function send(string $message): void
    {
        Log::warning('[КардиоКП] '.$message);

        $token = config('cardio.alerts.telegram_bot_token');
        $chat = config('cardio.alerts.telegram_chat_id');
        if (! $token || ! $chat) {
            return;
        }

        try {
            Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text' => '⚠️ КардиоКП: '.$message,
                'disable_web_page_preview' => true,
            ]);
        } catch (Throwable $e) {
            Log::error('Не удалось отправить оповещение в Telegram: '.$e->getMessage());
        }
    }
}
