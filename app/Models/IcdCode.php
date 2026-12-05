<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class IcdCode extends Model
{
    protected $guarded = ['id'];

    public function protocols(): BelongsToMany
    {
        return $this->belongsToMany(Protocol::class);
    }
}
