<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model { 
    protected $fillable = ['name','category','price','stock','description','image_url','is_active']; 
    protected $casts = ['is_active' => 'boolean']; 
    public function orderItems() { return $this->hasMany(OrderItem::class); }
}
