<?php

namespace App\Services\Security;

use App\Models\User;
use App\Support\RoleName;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class DeviceSessionVisibilityService
{
    /**
     * Hierarchy used to decide which users a viewer may inspect. Keys are compared
     * through RoleName::normalize(), so "SUPER-ADMIN" and "Superadmin" are the same rank.
     */
    private const ROLE_RANKS = [
        RoleName::CAPTURIST => 10,
        RoleName::ATTENDANCE => 10,
        RoleName::CHAPEL_COORDINATOR => 20,
        RoleName::PARISH_COORDINATOR => 30,
        RoleName::SUPERADMIN => 40,
    ];

    public function visibleUserIds(User $viewer): Collection
    {
        if ($viewer->isSuperadmin()) {
            return User::query()->pluck('id');
        }

        $viewerRank = $this->rank($viewer);
        if ($viewerRank === 0) {
            return collect();
        }

        // Match against the role names that actually exist in the database.
        $lowerRoles = Role::query()
            ->pluck('name')
            ->filter(fn (string $name): bool => $this->rankOf($name) > 0 && $this->rankOf($name) < $viewerRank)
            ->values();

        $query = User::query()
            ->where('id', '!=', $viewer->id)
            ->where(function ($users) use ($lowerRoles): void {
                if ($lowerRoles->isNotEmpty()) {
                    $users->whereHas('roles', fn ($roles) => $roles->whereIn('name', $lowerRoles))
                        ->orWhereDoesntHave('roles');
                } else {
                    $users->whereDoesntHave('roles');
                }
            });

        if ($lowerRoles->isNotEmpty()) {
            $query->whereDoesntHave('roles', fn ($roles) => $roles->whereNotIn('name', $lowerRoles));
        }

        if ($viewer->chapel_id !== null) {
            $query->where('chapel_id', $viewer->chapel_id);
        } elseif ($viewer->church_id !== null) {
            $query->where('church_id', $viewer->church_id);
        } else {
            return collect();
        }

        return $query->pluck('id');
    }

    public function canView(User $viewer, User $target): bool
    {
        return $this->visibleUserIds($viewer)->contains($target->id);
    }

    private function rank(User $user): int
    {
        return (int) ($user->getRoleNames()
            ->map(fn (string $role): int => $this->rankOf($role))
            ->max() ?? 0);
    }

    private function rankOf(string $roleName): int
    {
        $normalized = RoleName::normalize($roleName);

        foreach (self::ROLE_RANKS as $known => $rank) {
            if (RoleName::normalize($known) === $normalized) {
                return $rank;
            }
        }

        return 0;
    }
}
