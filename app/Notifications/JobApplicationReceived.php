<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the admins about a new job application; replying goes straight to the applicant.
 */
class JobApplicationReceived extends Notification
{
    use Queueable;

    public function __construct(public JobApplication $application) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->application;

        return (new MailMessage)
            ->subject('New application: '.$application->jobListing->title.' — '.$application->fullName())
            ->replyTo($application->email, $application->fullName())
            ->greeting('New job application')
            ->line('Job: '.$application->jobListing->title)
            ->line('From: '.$application->fullName().' <'.$application->email.'> · '.$application->phone)
            ->action('Review in admin', route('admin.careers.applications.show', $application));
    }
}
