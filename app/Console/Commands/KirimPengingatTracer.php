<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\TracerInvitation;
use App\Models\TracerPeriod;
use App\Notifications\BkkNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class KirimPengingatTracer extends Command
{
    protected $signature = 'tracer:kirim-pengingat {--period_id= : ID periode tracer (opsional)}';
    protected $description = 'Proses pengingat tracer study untuk alumni yang belum mengisi (kirim email jika SMTP dikonfigurasi)';

    public function handle(): int
    {
        $periods = TracerPeriod::query()->where('is_active', true);
        if ($id = $this->option('period_id')) {
            $periods->where('id', $id);
        }
        $periods = $periods->get();
        if ($periods->isEmpty()) {
            $this->info('Tidak ada periode tracer aktif.');

            return self::SUCCESS;
        }

        $total = 0;
        $usesRealSmtp = config('mail.default') && ! in_array(config('mail.default'), ['log', 'array'], true);

        foreach ($periods as $period) {
            $pending = TracerInvitation::with('alumni.user')->where('tracer_period_id', $period->id)->whereNull('filled_at')->get();
            foreach ($pending as $inv) {
                $email = $inv->alumni->user->email ?? null;
                $userId = $inv->alumni->user_id ?? null;
                $name = $inv->alumni->user->name ?? 'Alumni';
                $url = $inv->url;
                $subject = 'Pengingat Tracer Study - '.$period->nama;
                try {
                    if ($inv->alumni?->user) {
                        $inv->alumni->user->notify(new BkkNotification(
                            'Pengingat Tracer Study',
                            "Anda belum mengisi kuesioner Tracer Study '{$period->nama}'. Silakan lengkapi kurang dari 3 menit.",
                            route('tracer.show', $inv->token),
                            'warning'
                        ));
                    }
                    if (! $inv->sent_at) {
                        $inv->update(['sent_at' => now()]);
                    }
                    if ($email && $usesRealSmtp) {
                        Mail::raw("Yth. {$name},\n\nMohon mengisi Tracer Study '{$period->nama}' melalui tautan berikut:\n{$url}\n\nTerima kasih.\nBKK ".config('school.name'), function ($m) use ($email, $name, $subject) {
                            $m->to($email, $name)->subject($subject);
                        });
                    } else {
                        Log::info('Pengingat tracer (mail log/array)', ['email' => $email, 'name' => $name, 'url' => $url, 'period' => $period->nama]);
                        if ($email) {
                            EmailLog::recordSend($userId, $email, $subject, 'tracer_reminder', 'simulasi', 'Mailer dalam mode '.config('mail.default', 'log'));
                        }
                    }
                    $total++;
                } catch (\Throwable $e) {
                    Log::warning('Gagal kirim pengingat tracer', ['email' => $email, 'error' => $e->getMessage()]);
                    if ($email) {
                        EmailLog::recordSend($userId, $email, $subject, 'tracer_reminder', 'gagal', $e->getMessage());
                    }
                }
            }
        }

        ActivityLog::record('tracer_pengingat', "Pengingat tracer diproses untuk {$total} undangan belum isi.");
        $this->info("Pengingat diproses: {$total} undangan.");

        return self::SUCCESS;
    }
}
