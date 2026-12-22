<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Permintaan extends Model
{
    // user_id dan status sengaja tidak fillable: ditetapkan di server
    protected $fillable = ['dataset_id', 'catatan'];

    public static function kodeBaru(): string
    {
        return 'AK-' . strtoupper(Str::random(6));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dataset()
    {
        return $this->belongsTo(Dataset::class);
    }
}
