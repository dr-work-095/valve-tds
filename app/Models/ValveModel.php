<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ValveModel extends Model
{
    protected $connection = 'tenant';

    protected $table = 'valve_models';

    protected $fillable = [
        'name',
        'valve_category',
        'valve_type',
        'design_standard',
        'testing_standard',
        'face_to_face_standard',
        'end_connection_standard',
        'flange_facing_finish',
        'bonnet_cover_type',
        'bore_port_configuration',
        'flow_characteristic',
        'seat_leakage_class',
        'hsn_code',
        'default_tax_group_id',
        'schematic_image_path',
        'custom_attributes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'custom_attributes' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function dimensions(): HasMany
    {
        return $this->hasMany(ValveDimension::class);
    }

    public function bomTemplates(): HasMany
    {
        return $this->hasMany(ValveBomTemplate::class);
    }

    public function defaultTaxGroup(): BelongsTo
    {
        return $this->belongsTo(TaxGroup::class, 'default_tax_group_id');
    }

    public function isReady(): bool
    {
        return $this->is_active
            && $this->dimensions()->exists()
            && $this->bomTemplates()->exists();
    }
}
