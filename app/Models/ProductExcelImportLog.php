<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductExcelImportLog extends Model
{
    protected $fillable = [
        'user_id',
        'file_name',
        'rows_total',
        'variants_created',
        'variants_updated',
        'products_created',
        'skipped',
        'errors',
    ];

    protected function casts(): array
    {
        return [
            'errors' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
