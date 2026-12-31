<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nome', 'email', 'telefone', 'estado', 'cidade', 'data_de_nascimento'])]
class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_de_nascimento' => 'date',
        ];
    }

    public function planos(): BelongsToMany
    {
        return $this->belongsToMany(Plano::class, 'cliente_plano');
    }

    public function planoFree(): BelongsToMany
    {
        return $this->belongsToMany(Plano::class, 'cliente_plano')->where('nome', '=', 'Free');
    }

    public function getPodeDeletarAttribute(): bool
    {
        if ($this->estado == 'São Paulo' && $this->planoFree()->exists()) {
            return false;
        }

        return true;
    }
}
