<?php

namespace App\Providers;

use App\Models\EmailLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        URL::forceScheme('https');
        try {
            $settings = Cache::get('bkk_site_settings');
            if ($settings === null && Schema::hasTable('site_settings')) {
                $settings = SiteSetting::pluck('value', 'key')->all();
                Cache::forever('bkk_site_settings', $settings);
            }
            if (is_array($settings)) {
                foreach (['name', 'short_name', 'address', 'phone', 'email', 'bkk_email', 'tahun_ajaran', 'logo_path', 'bkk_logo_path', 'visi', 'misi', 'struktur_pengurus'] as $key) {
                    if (! empty($settings[$key])) {
                        config(["school.{$key}" => $settings[$key]]);
                    }
                }
            }
        } catch (\Throwable) {
            // Skip during early bootstrap / fresh migrations
        }

        Event::listen(MessageSent::class, function (MessageSent $event) {
            try {
                if (! Schema::hasTable('email_logs')) {
                    return;
                }
                $to = array_key_first($event->sent->getOriginalMessage()->getTo() ?? []) ?: '';
                if (! $to && method_exists($event->message, 'getTo')) {
                    $addrs = $event->message->getTo();
                    $to = ! empty($addrs) ? $addrs[0]->getAddress() : '';
                }
                $subject = method_exists($event->message, 'getSubject') ? ($event->message->getSubject() ?? '(Tanpa Subjek)') : '(Tanpa Subjek)';
                $userId = $to ? User::where('email', $to)->value('id') : null;
                $status = in_array(config('mail.default'), ['log', 'array'], true) ? 'simulasi' : 'terkirim';
                EmailLog::recordSend($userId, $to ?: '-', $subject, 'sistem_mail', $status);
            } catch (\Throwable) {
                // Jangan ganggu pengiriman email bila logging gagal
            }
        });
    }
}
