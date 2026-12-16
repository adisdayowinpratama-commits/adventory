<?php
namespace App\Http\Controllers;
use App\Models\Warehouse; use Illuminate\Http\Request; use Illuminate\Validation\Rule; use Inertia\Inertia;
class WarehouseController extends Controller {
 public function index(){return Inertia::render('Warehouses/Index',['warehouses'=>Warehouse::withCount('products')->orderBy('name')->get()]);}
 public function store(Request $r){$v=$r->validate(['code'=>['required','string','max:30','unique:warehouses,code'],'name'=>['required','string','max:255'],'location'=>['nullable','string','max:255'],'description'=>['nullable','string'],'is_active'=>['boolean']]); Warehouse::create($v); return back()->with('success','Gudang berhasil ditambahkan.');}
 public function update(Request $r, Warehouse $warehouse){$v=$r->validate(['code'=>['required','string','max:30',Rule::unique('warehouses')->ignore($warehouse->id)],'name'=>['required','string','max:255'],'location'=>['nullable','string','max:255'],'description'=>['nullable','string'],'is_active'=>['boolean']]);$warehouse->update($v);return back()->with('success','Gudang berhasil diperbarui.');}
 public function destroy(Warehouse $warehouse){if($warehouse->code==='MAIN')return back()->withErrors(['warehouse'=>'Gudang utama tidak dapat dihapus.']); if($warehouse->products()->wherePivot('stock','>',0)->exists())return back()->withErrors(['warehouse'=>'Gudang masih memiliki stok. Pindahkan stok terlebih dahulu.']);$warehouse->delete();return back()->with('success','Gudang berhasil dihapus.');}
}
