<?php

namespace App\Notifications;

use App\CrawledPage;
use App\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BrowserMessageDetected extends Notification
{
    use Queueable;

    /**
     * @var Website
     */
    private $website;

    /**
     * @var CrawledPage
     */
    private $page;

    /**
     * Create a new notification instance.
     */
    public function __construct(Website $website, CrawledPage $page)
    {
        $this->website = $website;
        $this->page = $page;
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
            ->subject('📟 Browser Message Detected: '.$this->website->url)
            ->markdown('mail.browser-message', [
                'website' => $this->website,
                'page' => $this->page,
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
            'website' => $this->website->url,
            'url' => $this->page->url,
            'messages' => $this->page->messages,
        ];
    }
}
