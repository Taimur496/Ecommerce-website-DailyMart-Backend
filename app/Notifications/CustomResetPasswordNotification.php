<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomResetPasswordNotification extends Notification
{
    use Queueable;

    public $token;
    public $email;

    /**
     * Create a new notification instance.
     */
    public function __construct($token, $email)
    {
        $this->token = $token;
        $this->email = $email;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Get frontend URL from environment or use default
        $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173'));

        // Build the reset URL for your React frontend
        $url = $frontendUrl . '/reset-password?' . http_build_query([
            'token' => $this->token,
            'email' => $this->email,
        ]);

        // Debug: Log to see if custom notification is being used
        error_log('=== CUSTOM NOTIFICATION USED ===');
        error_log('Token: ' . $this->token);
        error_log('Email: ' . $this->email);
        error_log('Frontend URL: ' . $frontendUrl);
        error_log('Generated URL: ' . $url);

        // return (new MailMessage)
        //     ->subject('Reset Password Notification')
        //     ->line('You are receiving this email because we received a password reset request for your account.')
        //     ->action('Reset Password', $url)
        //     ->line('This password reset link will expire in 60 minutes.')
        //     ->line('If you did not request a password reset, no further action is required.');

        // Using completely custom view
        return (new MailMessage)
            ->subject('Reset Your Password - ' . config('app.name'))
            ->view('emails.custom-password-reset', [
                'user' => $notifiable,
                'resetUrl' => $url,
                'appName' => config('app.name'),
                'token' => $this->token
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
