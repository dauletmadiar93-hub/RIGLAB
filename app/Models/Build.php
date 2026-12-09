<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Build extends Model
{
    protected $fillable = ['name', 'parts'];
    protected function casts(): array { return ['parts' => 'array']; }
}
