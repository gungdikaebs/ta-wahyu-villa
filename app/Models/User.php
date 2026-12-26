<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
    ];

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
            'role' => UserRole::class,
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'created_by');
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Determine whether the user is a villa owner.
     */
    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * Determine whether the user is a standard user.
     */
    public function isUser(): bool
    {
        return $this->role === UserRole::User;
    }

    /**
     * Determine whether the user has any of the given roles.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Get the public URL for the user's profile photo.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path === null
            ? null
            : Storage::disk('public')->url($this->photo_path);
    }

    /**
     * Normalize an Indonesian phone number to canonical 62... digits.
     */
    public static function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        $cleaned = preg_replace('/[\s\-().]+/', '', $trimmed) ?? $trimmed;

        if (! preg_match('/^\+?[0-9]+$/', $cleaned)) {
            return $trimmed;
        }

        $digits = ltrim($cleaned, '+');

        if (str_starts_with($digits, '62')) {
            return '62'.ltrim(substr($digits, 2), '0');
        }

        return '62'.ltrim($digits, '0');
    }

    /**
     * Build a wa.me link for contacting the user on WhatsApp.
     */
    public function whatsappUrl(?string $message = null): ?string
    {
        $normalized = self::normalizePhone($this->phone);

        if ($normalized === null || ! preg_match('/^62[0-9]{7,15}$/', $normalized)) {
            return null;
        }

        $url = 'https://wa.me/'.$normalized;

        return $message !== null && $message !== ''
            ? $url.'?text='.rawurlencode($message)
            : $url;
    }
}
