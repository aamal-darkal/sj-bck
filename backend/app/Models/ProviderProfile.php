<?php

namespace App\Models;

use App\Models\Concerns\FiltersByDistance;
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
    use FiltersByDistance, HasFactory;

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
     * @return HasMany<Service, $this>
     */
    public function visibleServices(): HasMany
    {
        return $this->services()->where('is_visible', true);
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

    /**
     * Publicly visible providers with something to offer, with the number of their visible services and the ratings of all of them together.
     *
     * @param  Builder<ProviderProfile>  $query
     */
    public function scopeBrowsable(Builder $query): void
    {
        $query->publiclyVisible()
            ->whereHas('visibleServices')
            ->withCount('visibleServices')
            ->withSum('visibleServices as ratings_count', 'ratings_count')
            ->addSelect(['avg_rating' => Service::query()
                ->selectRaw('sum(avg_rating * ratings_count) * 1.0 / nullif(sum(ratings_count), 0)')
                ->whereColumn('provider_id', 'provider_profiles.id')
                ->where('is_visible', true)]);
    }

    /**
     * The filters shared by the provider list and the map.
     *
     * @param  Builder<ProviderProfile>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeMatching(Builder $query, array $filters): void
    {
        $query
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('main_category_id', $id))
            ->when($filters['sub_category_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas('subCategories', fn (Builder $query) => $query->whereKey($id)))
            ->when($filters['trip_types'] ?? null, fn (Builder $query, array $types) => $query->whereHas('mainCategory.tripTypes', fn (Builder $query) => $query->whereIn('trip_type', $types)))
            ->when($filters['interest_id'] ?? null, fn (Builder $query, int $id) => $query->where(
                fn (Builder $query) => $query->whereHas('interests', fn (Builder $query) => $query->whereKey($id))
                    ->orWhereHas('visibleServices.interests', fn (Builder $query) => $query->whereKey($id))
            ))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('business_name', "%{$search}%")
                    ->orWhereHas('visibleServices', fn (Builder $query) => $query->whereLike('name', "%{$search}%"))
            ));
    }
}
