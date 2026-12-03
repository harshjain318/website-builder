<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $guarded = [];
    public function sources() { return $this->hasMany(Source::class); }
    public function facts() { return $this->hasMany(Fact::class); }
    public function questions() { return $this->hasMany(Question::class); }
    public function site() { return $this->hasOne(Site::class); }
}
