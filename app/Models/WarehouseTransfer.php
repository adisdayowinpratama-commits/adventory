<?php
namespace App\Models;
use App\Models\Concerns\TracksCreator;
use Illuminate\Database\Eloquent\Model;
class WarehouseTransfer extends Model {
    use TracksCreator;
 protected $fillable=['transaction_code','from_warehouse_id','to_warehouse_id','transaction_date','notes']; protected function casts(): array {return ['transaction_date'=>'date'];} public function fromWarehouse(){return $this->belongsTo(Warehouse::class,'from_warehouse_id');} public function toWarehouse(){return $this->belongsTo(Warehouse::class,'to_warehouse_id');} public function items(){return $this->hasMany(WarehouseTransferItem::class);} }
