<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $birth_date
 */
#[Fillable(['name', 'email', 'phone', 'state', 'city', 'birth_date'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /** @return BelongsToMany<Plan, $this> */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'client_plan');
    }

    /** @return BelongsToMany<Plan, $this> */
    public function freePlan(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'client_plan')->where('name', '=', 'Free');
    }

    public function getCanDeleteAttribute(): bool
    {
        return ! ($this->state === 'São Paulo' && $this->freePlan->isNotEmpty());
    }
}
