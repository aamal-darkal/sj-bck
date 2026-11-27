<?php

namespace App\Models;

use Database\Factories\SubCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'name'])]
class SubCategory extends Model
{
    /** @use HasFactory<SubCategoryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ServiceTemplate, $this>
     */
    public function serviceTemplates(): HasMany
    {
        return $this->hasMany(ServiceTemplate::class);
    }

    /**
     * @return BelongsToMany<ProviderProfile, $this>
     */
    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(ProviderProfile::class, 'provider_sub_categories', 'sub_category_id', 'provider_id');
    }

    /**
     * Whether providers or service templates depend on this sub-category, so it must not be deleted.
     */
    public function isInUse(): bool
    {
        return $this->providers()->exists() || $this->serviceTemplates()->exists();
    }
}
