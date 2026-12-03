<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];
    protected $casts = ['options' => 'array'];
    public function business() { return $this->belongsTo(Business::class); }
}
