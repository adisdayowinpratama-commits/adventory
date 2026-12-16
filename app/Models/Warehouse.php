<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class Warehouse extends Model {
 protected $fillable=['code','name','location','description','is_active'];
 protected function casts(): array { return ['is_active'=>'boolean']; }
 public function products(): BelongsToMany { return $this->belongsToMany(Product::class)->withPivot(['stock','minimum_stock'])->withTimestamps(); }
}
