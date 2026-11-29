<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'person_type',
        'rfc',
        'full_name',
        'business_name',
        'legal_representative_name',
        'email',
        'phone',
        'contract_start_date',
        'contract_end_date',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class);
    }
}