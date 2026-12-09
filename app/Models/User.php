<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['password' => 'hashed']; }
    public function cartItems(): HasMany { return $this->hasMany(CartItem::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function builds(): HasMany { return $this->hasMany(Build::class); }
}
