<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PlanoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nome', 'valor_mensal'])]
class Plano extends Model
{
    /** @use HasFactory<PlanoFactory> */
    use HasFactory, SoftDeletes;

    /** @return BelongsToMany<Cliente, $this> */
    public function clientes(): BelongsToMany
    {
        return $this->belongsToMany(Cliente::class, 'cliente_plano');
    }
}
