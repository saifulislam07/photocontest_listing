<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function linkViewLogs(): HasMany
    {
        return $this->hasMany(LinkViewLog::class);
    }

    public function contestViewLogs(): HasMany
    {
        return $this->hasMany(ContestViewLog::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function favoriteContests()
    {
        return $this->belongsToMany(Contest::class, 'user_favorite_contests')->withTimestamps();
    }

    /**
     * Send the reset link to whichever front end owns password reset.
     *
     * During the migration both front ends are live (plan 14), so the target is
     * config-driven: app.frontend_url sends people to the React app, and with
     * it unset the mail keeps pointing at the Blade route exactly as before.
     */
    public function sendPasswordResetNotification($token): void
    {
        $frontend = rtrim((string) config('app.frontend_url'), '/');

        if ($frontend === '') {
            parent::sendPasswordResetNotification($token);

            return;
        }

        $this->notify(new ResetPasswordNotification(
            $frontend.'/reset-password/'.$token.'?email='.urlencode($this->getEmailForPasswordReset())
        ));
    }
}
