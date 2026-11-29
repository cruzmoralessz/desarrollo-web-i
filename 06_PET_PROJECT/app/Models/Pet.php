<?php

namespace App\Models;

use App\Events\PetRegistered;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pet extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'age',
        'breed',
        'color',
        'weight',
        'gender',
        'is_vaccinated',
        'birth_date',
        'microchip_number',
        'user_id',
    ];

    protected $casts = [
        'is_vaccinated' => 'boolean',
        'birth_date' => 'date',
    ];

    // Una mascota pertenece a un usuario (su dueño).
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Una mascota puede tener muchas etiquetas y una etiqueta puede estar en muchas mascotas.
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    // Cuando se registra una mascota, avisamos que ocurrió el evento.
    protected static function booted(): void
    {
        static::created(function (Pet $pet) {
            PetRegistered::dispatch($pet);
        });
    }

    // Filtra únicamente las mascotas vacunadas.
    public function scopeVaccinated($query)
    {
        return $query->where('is_vaccinated', true);
    }

    // Filtra mascotas por género.
    public function scopeGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    // Filtra mascotas mayores o iguales a la edad indicada.
    public function scopeOlderThan($query, $age)
    {
        return $query->where('age', '>=', $age);
    }

    // Obtiene las mascotas vacunadas junto con su dueño y sus etiquetas.
    public static function getPetsReadyForCheckup()
    {
        return self::with(['owner', 'tags'])
            ->vaccinated()
            ->orderBy('age', 'desc')
            ->get();
    }

    // Obtiene todas las mascotas junto con los datos de su dueño y sus etiquetas.
    public static function getPetsWithOwners()
    {
        return self::with(['owner', 'tags'])
            ->orderBy('name')
            ->get();
    }
}
