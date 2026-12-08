<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => Unit::class,
            'is_active' => 'boolean',
        ];
    }
}
