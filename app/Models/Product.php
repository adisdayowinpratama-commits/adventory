<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{

    public function stockOutItems()
{
    return $this->hasMany(StockOutItem::class);
}

    public function stockInItems()
{
    return $this->hasMany(StockInItem::class);
}

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'unit',
        'purchase_price',
        'selling_price',
        'stock',
        'minimum_stock',
        'description',
    ];

    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class)->withPivot(['stock', 'minimum_stock'])->withTimestamps();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}