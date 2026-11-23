<?php

namespace App\Models;

use Database\Factories\ComplaintReasonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['label'])]
#[WithoutTimestamps]
class ComplaintReason extends Model
{
    /** @use HasFactory<ComplaintReasonFactory> */
    use HasFactory;
}
