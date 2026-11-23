<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'field_id', 'value'])]
class ServiceFieldValue extends Model
{
    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<TemplateField, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(TemplateField::class, 'field_id');
    }
}
