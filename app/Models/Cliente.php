<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $data_de_nascimento
 */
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

    /** @return BelongsToMany<Plano, $this> */
    public function planos(): BelongsToMany
    {
        return $this->belongsToMany(Plano::class, 'cliente_plano');
    }

    /** @return BelongsToMany<Plano, $this> */
    public function planoFree(): BelongsToMany
    {
        return $this->belongsToMany(Plano::class, 'cliente_plano')->where('nome', '=', 'Free');
    }

    public function getPodeDeletarAttribute(): bool
    {
        return ! ($this->estado === 'São Paulo' && $this->planoFree->isNotEmpty());
    }
}
