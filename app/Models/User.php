<?php

namespace App\Models;

use A2Insights\FilamentSaas\User\Settings;
use Cog\Contracts\Ban\Bannable as BannableContract;
use Cog\Laravel\Ban\Traits\Bannable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;
use TaylorNetwork\UsernameGenerator\FindSimilarUsernames;
use Wallo\FilamentCompanies\SetsProfilePhotoFromUrl;

class User extends Authenticatable implements BannableContract, FilamentUser, HasAvatar, HasMedia, MustVerifyEmail
{
    use Bannable,
        FindSimilarUsernames,
        HasApiTokens,
        HasFactory,
        HasRoles,
        InteractsWithMedia,
        Notifiable,
        SetsProfilePhotoFromUrl,
        SoftDeletes,
        TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'username',
        'avatar_url',
        'password',
        'force_password_reset',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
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
            'settings' => Settings::class,
            'force_password_reset' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'sysadmin') {
            return $this->hasRole('super_admin');
        }

        return true;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatars')->singleFile();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        $media = $this->getFirstMedia('avatars');

        if ($media) {
            return $media->getDiskName() === 's3'
                ? $media->getTemporaryUrl(now()->addMinutes(60))
                : $media->getUrl();
        }

        if ($this->avatar_url && config('filament.default_filesystem_disk') === 's3') {
            return Storage::disk('avatars')->temporaryUrl(
                $this->avatar_url,
                now()->addMinutes(60),
            );
        }

        return $this->avatar_url ? Storage::url($this->avatar_url) : null;
    }
}
