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
        'is_judge',
        'admin_otp_verified_at',
        'work_unit',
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
            'is_judge' => 'boolean',
            'admin_otp_verified_at' => 'datetime',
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

    public function hasCompetitionPermission(Competition $competition, string $permission): bool
    {
        if (str_starts_with($permission, 'competition.')) {
            return $this->hasPermission('competition.'.$competition->id.'.'.substr($permission, 12));
        }

        return $this->hasPermission($permission) || $this->hasPermission('competition.'.$competition->id.'.'.$permission);
    }

    /** Được xuất bản Excel nội bộ có thông tin cá nhân chi tiết của đội thi, người hướng dẫn, cán bộ nộp bài. */
    public function canExportPersonalData(Competition $competition): bool
    {
        return $this->hasCompetitionPermission($competition, 'competition.export_personal');
    }

    public function canOpenCompetitionSection(Competition $competition, string $section): bool
    {
        $legacy = config('permissions.competition_menu')[$section][2];

        return collect([...$legacy, 'competition.'.$section])
            ->contains(fn (string $permission) => $this->hasCompetitionPermission($competition, $permission));
    }

    /** Null denotes access to all competitions. */
    public function visibleCompetitionIds(): ?array
    {
        $menu = config('permissions.competition_menu');
        $legacy = collect($menu)->pluck(2)->flatten()->unique();
        if ($this->is_admin || $legacy->contains(fn ($permission) => $this->hasPermission($permission))) {
            return null;
        }

        $visiblePermissions = array_merge(array_keys($menu), $legacy->all());

        return $this->roles->pluck('permissions')->flatten()->filter()->map(function ($permission) use ($visiblePermissions) {
            if (preg_match('/^competition\.([1-9][0-9]*)\.(.+)$/D', $permission, $parts)
                && in_array($parts[2], $visiblePermissions, true)) {
                return (int) $parts[1];
            }

            return null;
        })->filter()->unique()->values()->all();
    }

    public function canListCompetitions(): bool
    {
        return $this->hasPermission('competitions.list') || $this->hasPermission('competitions.create')
            || $this->visibleCompetitionIds() !== [];
    }

    public function adminHomeRoute(): string
    {
        if ($this->is_judge && !$this->is_admin && !$this->roles()->exists()) return 'judge.projects';
        $routes = [
            'dashboard.view' => 'admin.dashboard',
            'news.view' => 'admin.posts.index',
            'contacts.manage' => 'admin.contact-messages.index',
            'accounts.manage' => 'admin.users.index',
            'accounts.permissions.manage' => 'admin.roles.index',
            'news.permissions.manage' => 'admin.roles.index',
            'honors.manage' => 'admin.banners.index',
            'honors.content' => 'admin.honors.index',
            'gallery.view' => 'admin.gallery-categories.index',
            'gallery.manage' => 'admin.gallery-categories.index',
            'banners.manage' => 'admin.banners.index',
            'accounts.users.manage' => 'admin.users.index',
            'accounts.submitters.manage' => 'admin.submitters.index',
            'accounts.judges.manage' => 'admin.judge-accounts.index',
            'system.settings.manage' => 'admin.settings.edit',
            'system.audit.view' => 'admin.system-logs.index',
        ];
        foreach ($routes as $permission => $route) {
            if ($this->hasPermission($permission)) return $route;
        }
        if ($this->canListCompetitions()) return 'admin.competitions.index';
        if (collect(['news.create', 'news.edit', 'videos.manage', 'media.manage'])->contains(fn ($permission) => $this->hasPermission($permission))) {
            return 'admin.media.index';
        }
        return 'admin.profile.edit';
    }
}
