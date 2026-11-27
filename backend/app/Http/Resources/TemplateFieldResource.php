<?php

namespace App\Http\Resources;

use App\Models\TemplateField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TemplateField
 */
class TemplateFieldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'field_key' => $this->field_key,
            'label' => $this->label,
            'description' => $this->description,
            'data_type' => $this->data_type,
            'is_required' => $this->is_required,
            'options' => $this->options,
            'sort_order' => $this->sort_order,
            'is_in_use' => $this->whenHas('values_exists', fn () => (bool) $this->values_exists),
        ];
    }
}
