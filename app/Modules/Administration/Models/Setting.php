<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'administration_settings';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
