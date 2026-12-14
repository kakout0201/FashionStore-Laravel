<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends LegacyModel
{
    protected $table = 'ProductReviews';
    protected $primaryKey = 'ReviewID';

    protected function casts(): array
    {
        return [
            'Rating' => 'integer',
            'CreatedAt' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ProductID', 'ProductID');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }
}
