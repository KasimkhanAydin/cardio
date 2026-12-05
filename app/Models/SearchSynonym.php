<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Синоним или сокращение для поиска: term «фп» → synonyms ["фибрилляция предсердий", ...].
 */
class SearchSynonym extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'synonyms' => 'array',
        ];
    }
}
