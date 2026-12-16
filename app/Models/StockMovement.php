<?php
namespace App\Models;
use App\Models\Concerns\TracksCreator;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model {
    use TracksCreator;
 protected $fillable=['product_id','warehouse_id','type','reference_code','quantity','stock_before','stock_after','movement_date','notes']; protected function casts(): array { return ['movement_date'=>'date']; } public function product(){return $this->belongsTo(Product::class);} public function warehouse(){return $this->belongsTo(Warehouse::class);} }
