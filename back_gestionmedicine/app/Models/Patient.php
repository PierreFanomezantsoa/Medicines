<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'nom','prenom','date_naissance','telephone','adresse'
    ];

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class);
    }
}
