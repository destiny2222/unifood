<?php

namespace App\Models;

use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Someone's application for a job listing. The CV lives on the private "local" disk.
 */
class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory;

    public const RESUME_DISK = 'local';

    public const STATUS_NEW = 'new';

    public const STATUS_REVIEWING = 'reviewing';

    public const STATUS_HIRED = 'hired';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_REVIEWING => 'Reviewing',
        'shortlisted' => 'Shortlisted',
        'rejected' => 'Rejected',
        self::STATUS_HIRED => 'Hired',
    ];

    protected $fillable = [
        'job_listing_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'cover_letter',
        'resume_path',
        'resume_name',
        'status',
    ];

    /**
     * The CV file goes with the application.
     */
    protected static function booted(): void
    {
        static::deleted(function (JobApplication $application) {
            Storage::disk(self::RESUME_DISK)->delete($application->resume_path);
        });
    }

    /**
     * @return BelongsTo<JobListing, $this>
     */
    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Bootstrap badge colour used in the admin list.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_NEW => 'bg-primary-subtle text-primary',
            self::STATUS_REVIEWING => 'bg-info-subtle text-info',
            'shortlisted' => 'bg-warning-subtle text-warning',
            'rejected' => 'bg-danger-subtle text-danger',
            default => 'bg-success-subtle text-success',
        };
    }
}
