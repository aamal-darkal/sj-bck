<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use LogicException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Words that start a compound first name.
     */
    private const NAME_PREFIXES = ['عبد', 'أبو', 'ابو', 'أبي', 'أم', 'ام'];

    /**
     * A changed email is never trusted as verified, and pending password resets of the old address are dropped,
     * whichever code path changes it. The main admin's flag, role and status never change.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->getOriginal('is_main_admin') && $user->isDirty(['is_main_admin', 'role', 'status'])) {
                throw new LogicException('The main admin keeps its flag, role and status.');
            }

            if ($user->isDirty('email') && ! $user->isDirty('email_verified_at')) {
                $user->email_verified_at = null;
            }
        });

        static::updated(function (User $user): void {
            if ($user->wasChanged('email')) {
                DB::table(config('auth.passwords.users.table'))->where('email', $user->getOriginal('email'))->delete();
            }
        });
    }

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
            'is_main_admin' => 'boolean',
        ];
    }

    public function isMainAdmin(): bool
    {
        return $this->role === 'admin' && $this->is_main_admin;
    }

    /**
     * A booking still held at the provider whose dates have not passed. As an admin the user could no longer
     * cancel it, so such a tourist is not promoted.
     */
    public function hasActiveBooking(): bool
    {
        return $this->bookings()
            ->whereIn('status', Booking::ACTIVE)
            ->whereDate('end_date', '>=', today())
            ->exists();
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    /**
     * The first name only, keeping compound Arabic names such as "عبد الله" or "أبو بكر" together.
     */
    public function firstName(): string
    {
        $words = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];

        if (count($words) > 1 && in_array($words[0], self::NAME_PREFIXES, true)) {
            return $words[0].' '.$words[1];
        }

        return $words[0];
    }

    /**
     * @return HasOne<ProviderProfile, $this>
     */
    public function providerProfile(): HasOne
    {
        return $this->hasOne(ProviderProfile::class);
    }

    /**
     * @return BelongsToMany<Interest, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class, 'user_interests')
            ->withPivot('answer')
            ->withTimestamps();
    }

    /**
     * @return HasMany<UserContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(UserContact::class);
    }

    /**
     * @return HasMany<GroupTripRegistration, $this>
     */
    public function groupTripRegistrations(): HasMany
    {
        return $this->hasMany(GroupTripRegistration::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<Plan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
