<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Lets the applicant know their application arrived.
 */
class JobApplicationConfirmation extends Notification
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
        $jobTitle = $application->jobListing->title;

        return (new MailMessage)
            ->subject('We have received your application: '.$jobTitle)
            ->greeting('Hi '.$application->first_name.',')
            ->line('Thank you for applying for the '.$jobTitle.' position at '.config('app.name').'.')
            ->line('We have received your application and CV. Our team will review it and get back to you if your experience matches what we are looking for.')
            ->action('View the job', route('frontend.careers.show', $application->jobListing))
            ->salutation('Kind regards, '.config('app.name').' team');
    }
}
