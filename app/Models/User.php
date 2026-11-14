<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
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
            'is_admin' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->is_admin) return true;

        return $this->roles->contains(fn (Role $role) => $role->hasPermission($permission));
    }

    public function canAccessAdmin(): bool
    {
        return $this->is_admin || $this->roles()->exists();
    }

    public function adminHomeRoute(): string
    {
        $routes = [
            'dashboard.view' => 'admin.dashboard',
            'news.view' => 'admin.posts.index',
            'contacts.manage' => 'admin.contact-messages.index',
            'accounts.manage' => 'admin.users.index',
            'news.permissions.manage' => 'admin.roles.index',
            'honors.manage' => 'admin.banners.index',
            'submissions.rounds.manage' => 'admin.competitions.index',
        ];
        foreach ($routes as $permission => $route) {
            if ($this->hasPermission($permission)) return $route;
        }
        if (collect(['news.create', 'news.edit', 'videos.manage'])->contains(fn ($permission) => $this->hasPermission($permission))) {
            return 'admin.media.index';
        }
        return 'admin.profile.edit';
    }
}
