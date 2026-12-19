<?php

namespace App\Providers;

use App\Models\EmailLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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

        // Rate limiter ramah Wi-Fi sekolah/NAT: batasi per-HP/akun/tiket agar double-tap terblokir tanpa memblokir peserta lain di IP yang sama
        RateLimiter::for('jobfair-register', function (Request $request) {
            $identity = strtolower(trim((string) ($request->input('umum_phone') ?: $request->input('kode_atau_hp') ?: $request->input('umum_nik') ?: 'anon')));

            return [
                Limit::perMinute(10)->by($identity.'|'.$request->ip()),
                Limit::perMinute(240)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('jobfair-scan', function (Request $request) {
            $key = $request->user()?->id
                ? 'user:'.$request->user()->id
                : 'tok:'.strtoupper((string) ($request->route('token') ?: $request->ip()));

            return [
                Limit::perMinute(30)->by($key),
                Limit::perMinute(300)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('jobfair-status', function (Request $request) {
            $key = $request->user()?->id
                ? 'user:'.$request->user()->id
                : 'tok:'.strtoupper((string) ($request->route('token') ?: $request->ip()));

            return [
                Limit::perMinute(20)->by($key),
                Limit::perMinute(360)->by('ip:'.$request->ip()),
            ];
        });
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
