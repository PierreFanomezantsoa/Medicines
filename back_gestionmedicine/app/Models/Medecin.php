<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medecin extends Model
{
    protected $fillable = ['nom','specialite','telephone'];

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class);
    }
}

