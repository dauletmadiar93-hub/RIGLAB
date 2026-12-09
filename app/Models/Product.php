<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['specs' => 'array', 'price' => 'integer', 'stock' => 'integer', 'active' => 'boolean', 'featured' => 'boolean']; }
    public function getRouteKeyName(): string { return 'slug'; }
    public function scopeAvailable($query) { return $query->where('active', true); }
}
