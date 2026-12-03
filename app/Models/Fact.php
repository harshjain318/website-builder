<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Fact extends Model
{
    protected $guarded = [];
    protected $casts = ['by_user' => 'boolean'];
    public function business() { return $this->belongsTo(Business::class); }
    public function source() { return $this->belongsTo(Source::class); }
}
