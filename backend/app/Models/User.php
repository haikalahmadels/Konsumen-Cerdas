<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// role is deliberately not fillable: it is never taken from request input
#[Fillable(['name', 'email', 'password', 'research_consent', 'consent_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'research_consent' => 'boolean',
            'consent_at' => 'datetime',
        ];
    }

    public function complaintDrafts(): HasMany
    {
        return $this->hasMany(ComplaintDraft::class);
    }

    public function communityReports(): HasMany
    {
        return $this->hasMany(CommunityReport::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
