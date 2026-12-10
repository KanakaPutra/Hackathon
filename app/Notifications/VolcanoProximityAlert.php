<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class VolcanoProximityAlert extends Notification
{
    use Queueable;

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     region: string,
     *     distance_km: float,
     *     official_status: string,
     *     level_number: int,
     *     radius_km: float,
     *     ash_wind_label: string|null,
     *     ash_wind_description: string|null,
     *     recommendation: string|null,
     *     updated_at: string
     * }  $alert
     */
    public function __construct(public readonly array $alert) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $recipientName = $notifiable instanceof User ? $notifiable->name : 'Pengguna KALDERA';
        $volcanoName = $this->alert['name'];
        $status = $this->alert['official_status'];
        $distance = number_format($this->alert['distance_km'], 1, '.', '');
        $radius = number_format($this->alert['radius_km'], 0, '.', '');
        $region = $this->alert['region'];

        $mail = (new MailMessage)
            ->subject("[PERINGATAN {$status}] Anda berada {$distance} km dari {$volcanoName}")
            ->greeting("Halo {$recipientName},")
            ->line("Sistem pemantauan KALDERA mendeteksi lokasi Anda saat ini berada dalam radius {$radius} km dari **{$volcanoName}** ({$region}) yang berstatus resmi **{$status}**.")
            ->line("**Jarak dari kawah:** {$distance} km")
            ->line("**Status Resmi MAGMA:** {$status}");

        if (! empty($this->alert['ash_wind_label'])) {
            $ashLine = "**Arah Angin Abu:** {$this->alert['ash_wind_label']}";
            if (! empty($this->alert['ash_wind_description'])) {
                $ashLine .= " — {$this->alert['ash_wind_description']}";
            }
            $mail->line($ashLine);
        }

        if (! empty($this->alert['recommendation'])) {
            $mail->line('**Rekomendasi PVMBG:** '.Str::limit(preg_replace('/\s+/', ' ', $this->alert['recommendation']) ?? $this->alert['recommendation'], 420));
        }

        $mail
            ->line('**Nomor Darurat Nasional:** 112 (Darurat Terpadu) • 115 (BASARNAS) • 117 (BNPB) • 119 (Ambulans) • 113 (Damkar).')
            ->action('Buka Peta & Panduan Darurat', url('/'))
            ->line("Sumber: MAGMA Indonesia, PVMBG • Pembaruan: {$this->alert['updated_at']}. Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.");

        return $mail;
    }
}
