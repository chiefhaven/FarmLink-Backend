<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class financialInstitution extends Model
{
    /** @use HasFactory<\Database\Factories\FinancialInstitutionFactory> */
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['name', 'logo_image','address','description','contact','email','website'];

    protected $appends = ['logo_url'];

    public function getLogoUrlAttribute()
    {
        return $this->logo_image
            ? asset('storage/' . (str_contains($this->logo_image, '/') ? $this->logo_image : 'financialinstitutions/' . $this->logo_image))
            : null;
    }
}
