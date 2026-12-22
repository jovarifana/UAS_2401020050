<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dataset extends Model
{
    protected $fillable = ['kode', 'nama'];

    public function permintaans()
    {
        return $this->hasMany(Permintaan::class);
    }
}
