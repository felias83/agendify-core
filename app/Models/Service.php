<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    /** @use HasFactory<\Database\Factories\ServiceFactory> */
    use HasFactory;
    use SoftDeletes;
    protected $fillable = [
        'name',
        'duration_minutes',
        'price',
        'provider_id'
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}