<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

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
            'role' => 'string',
        ];
    }

    /**
     * Check if user can access admin features.
     *
     * @return bool
     */
    public function canAccessAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Panel teknisi: admin + teknisi.
     */
    public function canAccessTeknisi(): bool
    {
        return in_array($this->role, ['admin', 'teknisi'], true);
    }

    /**
     * Role ternormalisasi untuk UI (data lama 'user' = mahasiswa).
     */
    public function displayRole(): string
    {
        return match ($this->role) {
            'admin' => 'admin',
            'teknisi' => 'teknisi',
            default => 'mahasiswa',
        };
    }
}
