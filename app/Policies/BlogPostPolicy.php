<?php

namespace App\Policies;

use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Models\BlogPost;
use App\Models\User;

class BlogPostPolicy
{
    public function viewAny(?User $user): bool
    {
        if ($user === null) {
            return true;
        }

        return $this->canManageAny($user);
    }

    public function view(?User $user, BlogPost $post): bool
    {
        if ($post->status === BlogPost::STATUS_PUBLISHED && ($post->published_at === null || $post->published_at->isPast())) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $this->update($user, $post);
    }

    public function create(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function publish(User $user, ?BlogPost $post = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            if ($post === null) {
                return true;
            }

            if ($this->isFederalAdmin($user)) {
                return $post->tenant_id === null || $post->tenant_id === $user->tenant_id;
            }

            return $post->tenant_id === $user->tenant_id;
        }

        return false;
    }

    public function manageGlobal(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->isFederalAdmin($user);
    }

    public function update(User $user, BlogPost $post): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($this->isFederalAdmin($user)) {
            return $post->tenant_id === null || $post->tenant_id === $user->tenant_id;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin) || $user->hasRoleInTenant(UserRole::EnergyAnalyst)) {
            return $post->tenant_id !== null && $post->tenant_id === $user->tenant_id;
        }

        return false;
    }

    public function delete(User $user, BlogPost $post): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($this->isFederalAdmin($user)) {
            return $post->tenant_id === null || $post->tenant_id === $user->tenant_id;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin)
            && $post->tenant_id !== null
            && $post->tenant_id === $user->tenant_id;
    }

    private function canManageAny(User $user): bool
    {
        return $this->create($user);
    }

    private function isFederalAdmin(User $user): bool
    {
        if (! $user->hasRoleInTenant(UserRole::StateAdmin)) {
            return false;
        }

        return $user->tenant?->tenant_type === TenantType::Federal;
    }
}
