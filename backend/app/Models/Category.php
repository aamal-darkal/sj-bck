<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * @return HasMany<SubCategory, $this>
     */
    public function subCategories(): HasMany
    {
        return $this->hasMany(SubCategory::class);
    }

    /**
     * @return HasMany<CategoryTripType, $this>
     */
    public function tripTypes(): HasMany
    {
        return $this->hasMany(CategoryTripType::class);
    }

    /**
     * @return HasMany<ServiceTemplate, $this>
     */
    public function serviceTemplates(): HasMany
    {
        return $this->hasMany(ServiceTemplate::class);
    }

    /**
     * @return HasMany<ProviderProfile, $this>
     */
    public function providers(): HasMany
    {
        return $this->hasMany(ProviderProfile::class, 'main_category_id');
    }

    /**
     * Whether providers or service templates depend on this category, so it must not be deleted.
     */
    public function isInUse(): bool
    {
        return $this->providers()->exists() || $this->serviceTemplates()->exists();
    }
}
