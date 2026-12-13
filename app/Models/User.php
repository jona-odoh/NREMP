<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Services\TenantContext;
use App\Traits\BelongsToTenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property int|null $lga_id
 * @property array<int, int>|null $assigned_lga_ids
 * @property array<int, int>|null $assigned_ward_ids
 * @property array<string, bool>|null $notification_preferences
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property UserStatus $status
 * @property string $password
 */
class User extends Authenticatable
{
    use BelongsToTenant;
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use LogsActivity;
    use Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'lga_id',
        'assigned_lga_ids',
        'assigned_ward_ids',
        'name',
        'email',
        'phone',
        'avatar_path',
        'status',
        'password',
        'consent_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'assigned_lga_ids' => 'array',
            'assigned_ward_ids' => 'array',
            'notification_preferences' => 'array',
            'status' => UserStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'tenant_id', 'state_id', 'lga_id', 'status'])
            ->logOnlyDirty();
    }

    /**
     * @return BelongsTo<Lga, $this>
     */
    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    public function wantsEmailNotification(string $key): bool
    {
        $prefs = $this->notification_preferences ?? [];
        if (! array_key_exists($key, $prefs)) {
            return true;
        }

        return (bool) $prefs[$key];
    }

    public function isSuperAdmin(): bool
    {
        if ($this->tenant_id !== null) {
            return false;
        }

        return $this->hasRoleInTenant(UserRole::SuperAdmin, TenantContext::FEDERAL_TEAM_ID);
    }

    public function hasRoleInTenant(UserRole $role, ?int $tenantId = null): bool
    {
        $teamId = $tenantId ?? $this->tenant_id ?? TenantContext::FEDERAL_TEAM_ID;
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($teamId);

            return $this->roles()
                ->where('name', $role->value)
                ->exists();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * @return list<int>
     */
    public function effectiveLgaIds(): array
    {
        $ids = [];

        if ($this->lga_id !== null) {
            $ids[] = (int) $this->lga_id;
        }

        if (is_array($this->assigned_lga_ids)) {
            foreach ($this->assigned_lga_ids as $id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    public function canAccessLga(int $lgaId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (
            $this->hasRoleInTenant(UserRole::StateAdmin)
            || $this->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $this->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return true;
        }

        return in_array($lgaId, $this->effectiveLgaIds(), true);
    }

    public function canAccessWard(int $wardId, int $lgaId): bool
    {
        if (! $this->canAccessLga($lgaId)) {
            return false;
        }

        if (is_array($this->assigned_ward_ids) && $this->assigned_ward_ids !== []) {
            $wardIds = array_map(static fn (mixed $id): int => (int) $id, $this->assigned_ward_ids);

            return in_array($wardId, $wardIds, true);
        }

        return true;
    }
}
