<?php

namespace App\Models;

use Database\Factories\ProviderProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id', 'main_category_id', 'business_name', 'description', 'governorate_id', 'latitude', 'longitude',
    'main_image', 'account_status', 'review_note',
])]
class ProviderProfile extends Model
{
    /** @use HasFactory<ProviderProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The provider's contacts, stored on their user account.
     *
     * @return HasMany<UserContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(UserContact::class, 'user_id', 'user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function mainCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'main_category_id');
    }

    /**
     * @return BelongsToMany<SubCategory, $this>
     */
    public function subCategories(): BelongsToMany
    {
        return $this->belongsToMany(SubCategory::class, 'provider_sub_categories', 'provider_id', 'sub_category_id');
    }

    /**
     * @return BelongsToMany<Interest, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class, 'provider_interests', 'provider_id', 'interest_id');
    }

    /**
     * @return HasMany<ProviderImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProviderImage::class, 'provider_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProviderWorkingHour, $this>
     */
    public function workingHours(): HasMany
    {
        return $this->hasMany(ProviderWorkingHour::class, 'provider_id');
    }

    /**
     * @return HasOne<ProviderIntegration, $this>
     */
    public function integration(): HasOne
    {
        return $this->hasOne(ProviderIntegration::class, 'provider_id');
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'provider_id');
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return HasMany<GroupTrip, $this>
     */
    public function groupTrips(): HasMany
    {
        return $this->hasMany(GroupTrip::class, 'provider_id');
    }

    /**
     * Providers tourists may see: approved, with an active account.
     *
     * @param  Builder<ProviderProfile>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('account_status', 'approved')
            ->whereHas('user', fn (Builder $user) => $user->where('status', 'active'));
    }

}
