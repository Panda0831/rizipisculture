<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'exploitation_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_ADMIN = 'administrateur';

    public const ROLE_MANAGER = 'responsable';

    public const ROLE_AGENT = 'agent';

    protected $attributes = [
        'role' => self::ROLE_MANAGER,
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the exploitations owned by the user.
     */
    public function exploitations(): HasMany
    {
        return $this->hasMany(Exploitation::class);
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function constrainExploitations(Builder|QueryBuilder $query): Builder|QueryBuilder
    {
        if ($this->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder|QueryBuilder $scope): void {
            $scope->where('user_id', $this->id);
            if ($this->exploitation_id !== null) {
                $scope->orWhere('id', $this->exploitation_id);
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function canManage(): bool
    {
        return $this->isAdmin() || $this->role === self::ROLE_MANAGER;
    }

    /** @return list<int>|null Null means unrestricted (administrator). */
    public function accessibleExploitationIds(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        $ids = $this->exploitations()->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if ($this->exploitation_id !== null) {
            $ids[] = (int) $this->exploitation_id;
        }

        return array_values(array_unique($ids));
    }
}
