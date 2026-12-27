<?php

namespace App\Notifications;

use App\CertificateScan;
use App\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CertificateWillExpire extends Notification
{
    use Queueable;

    /**
     * @var Website
     */
    private $website;

    /**
     * @var CertificateScan
     */
    private $scan;

    /**
     * Create a new notification instance.
     */
    public function __construct(Website $website, CertificateScan $scan)
    {
        $this->website = $website;
        $this->scan = $scan;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('🔒 SSL expiring this week on: '.$this->website->url)
            ->markdown('mail.ssl-will-expire', [
                'website' => $this->website,
                'scan' => $this->scan,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'website_id' => $this->website->id,
            'website' => $this->website->certificate_hostname,
            'was_valid' => $this->scan->was_valid,
            'did_expire' => $this->scan->did_expire,
            'grade' => $this->scan->grade,
        ];
    }
}
