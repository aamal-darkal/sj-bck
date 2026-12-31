<?php

namespace App\Models;

use Database\Factories\ServiceTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'sub_category_id', 'requires_location', 'name', 'description'])]
class ServiceTemplate extends Model
{
    /** @use HasFactory<ServiceTemplateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_location' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<SubCategory, $this>
     */
    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * @return HasMany<TemplateField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(TemplateField::class, 'template_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'template_id');
    }

    /**
     * Templates a provider may use: in the provider's main category, and either general (no sub-category)
     * or for one of the provider's own sub-categories.
     *
     * @param  Builder<ServiceTemplate>  $query
     */
    public function scopeAvailableTo(Builder $query, ProviderProfile $provider): void
    {
        $query->where('category_id', $provider->main_category_id)
            ->where(fn (Builder $query) => $query
                ->whereNull('sub_category_id')
                ->orWhereIn('sub_category_id', $provider->subCategories()->select('sub_categories.id')));
    }

    /**
     * Whether its services are what a medical trip is built around, so they must describe their treatment.
     */
    public function requiresTreatment(): bool
    {
        return $this->category->tripTypes->contains(fn (CategoryTripType $type): bool => $type->trip_type === 'medical' && $type->is_anchor);
    }

    /**
     * Whether providers have created services from this template.
     */
    public function isInUse(): bool
    {
        return $this->services()->exists();
    }
}
