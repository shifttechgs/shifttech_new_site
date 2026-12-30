<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscoveryEvent extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public function discovery() { return $this->belongsTo(Discovery::class); }

    public function user() { return $this->belongsTo(User::class); }
}
