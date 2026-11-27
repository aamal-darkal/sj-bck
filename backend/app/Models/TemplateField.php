<?php

namespace App\Models;

use Database\Factories\TemplateFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['template_id', 'field_key', 'label', 'description', 'data_type', 'is_required', 'options', 'sort_order'])]
class TemplateField extends Model
{
    /** @use HasFactory<TemplateFieldFactory> */
    use HasFactory;

    public const DATA_TYPES = ['text', 'number', 'boolean', 'date', 'time', 'select', 'url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'options' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ServiceTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ServiceTemplate::class, 'template_id');
    }

    /**
     * @return HasMany<ServiceFieldValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(ServiceFieldValue::class, 'field_id');
    }

    /**
     * Whether services have stored a value for this field.
     */
    public function isInUse(): bool
    {
        return $this->values()->exists();
    }

    /**
     * The distinct values services have stored for this field.
     *
     * @return Collection<int, string>
     */
    public function usedValues(): Collection
    {
        return $this->values()->whereNotNull('value')->distinct()->pluck('value');
    }
}
