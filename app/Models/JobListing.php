<?php

namespace App\Models;

use Database\Factories\JobListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * A vacancy shown on the Careers page. Open jobs take applications, filled jobs stay
 * listed as taken, closed jobs are hidden.
 */
class JobListing extends Model
{
    /** @use HasFactory<JobListingFactory> */
    use HasFactory, HasSlug;

    public const STATUS_OPEN = 'open';

    public const STATUS_FILLED = 'filled';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_FILLED => 'Position filled',
        self::STATUS_CLOSED => 'Closed',
    ];

    public const EMPLOYMENT_TYPES = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'internship' => 'Internship',
    ];

    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'employment_type',
        'salary',
        'summary',
        'description',
        'requirements',
        'closes_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'closes_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Links already shared stay valid when the title is edited.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * @return HasMany<JobApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_FILLED]);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status !== self::STATUS_CLOSED;
    }

    public function isFilled(): bool
    {
        return $this->status === self::STATUS_FILLED;
    }

    public function hasPassedClosingDate(): bool
    {
        return $this->closes_on !== null && $this->closes_on->endOfDay()->isPast();
    }

    public function isAcceptingApplications(): bool
    {
        return $this->status === self::STATUS_OPEN && ! $this->hasPassedClosingDate();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function employmentTypeLabel(): string
    {
        return self::EMPLOYMENT_TYPES[$this->employment_type] ?? ucfirst($this->employment_type);
    }

    /**
     * What the storefront badge says about this job.
     */
    public function availabilityLabel(): string
    {
        return match (true) {
            $this->isFilled() => 'Position filled',
            $this->isAcceptingApplications() => 'Hiring now',
            default => 'Applications closed',
        };
    }

    /**
     * Bootstrap badge colour used in the admin list.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'bg-success-subtle text-success',
            self::STATUS_FILLED => 'bg-warning-subtle text-warning',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
