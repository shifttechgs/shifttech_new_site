<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscoveryReport extends Model
{

    protected $guarded = ['id'];

    protected $casts = ['body' => 'array', 'ai' => 'array'];

    public function discovery() { return $this->belongsTo(Discovery::class); }

}
