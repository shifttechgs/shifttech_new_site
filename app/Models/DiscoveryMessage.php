<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscoveryMessage extends Model
{

    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime'];

    public function discovery() { return $this->belongsTo(Discovery::class); }

}
