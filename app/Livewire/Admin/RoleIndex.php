<?php

namespace App\Livewire\Admin;

use App\Domains\Administration\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('layouts.app')]
#[Title('Role & Hak Akses')]
class RoleIndex extends Component
{
    public ?int $selectedRoleId = null;

    public string $searchPermission = '';

    /**
     * Filter tampilan izin: 'all' | 'active' | 'inactive' | 'sensitive'
     */
    public string $statusFilter = 'all';

    public function selectRole(int $roleId): void
    {
        $this->selectedRoleId = $roleId;
    }

    public function setStatusFilter(string $filter): void
    {
        $this->statusFilter = in_array($filter, ['all', 'active', 'inactive', 'sensitive'], true) ? $filter : 'all';
    }

    public function resetPermissionFilters(): void
    {
        $this->searchPermission = '';
        $this->statusFilter = 'all';
    }

    public function togglePermission(int $roleId, string $permissionName): void
    {
        if (! auth()->user()->can('manage_roles')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah izin jabatan.');
        }

        $role = Role::findOrFail($roleId);
        $friendlyLabel = PermissionCatalog::label($permissionName);

        // Protect Owner from losing administrative permissions
        if ($role->name === 'Owner' && in_array($permissionName, ['manage_roles', 'view_roles'], true)) {
            session()->flash('error', "Hak akses \"{$friendlyLabel}\" tidak dapat dimatikan dari jabatan Owner demi keamanan sistem.");

            return;
        }

        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
            session()->flash('message', "Hak akses \"{$friendlyLabel}\" berhasil dimatikan untuk jabatan {$role->name}.");
        } else {
            $role->givePermissionTo($permissionName);
            session()->flash('message', "Hak akses \"{$friendlyLabel}\" berhasil diaktifkan untuk jabatan {$role->name}.");
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function toggleGroupPermissions(int $roleId, string $groupName, bool $grant): void
    {
        if (! auth()->user()->can('manage_roles')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah izin jabatan.');
        }

        $role = Role::findOrFail($roleId);

        $groupPermNames = Permission::all()
            ->filter(fn ($perm) => PermissionCatalog::describe($perm->name)['group'] === $groupName)
            ->pluck('name');

        if ($groupPermNames->isEmpty()) {
            return;
        }

        if ($grant) {
            foreach ($groupPermNames as $permName) {
                if (! $role->hasPermissionTo($permName)) {
                    $role->givePermissionTo($permName);
                }
            }
            session()->flash('message', "Seluruh hak akses pada kategori \"{$groupName}\" berhasil diaktifkan untuk jabatan {$role->name}.");
        } else {
            $skippedProtected = false;
            foreach ($groupPermNames as $permName) {
                if ($role->name === 'Owner' && in_array($permName, ['manage_roles', 'view_roles'], true)) {
                    $skippedProtected = true;

                    continue;
                }
                if ($role->hasPermissionTo($permName)) {
                    $role->revokePermissionTo($permName);
                }
            }

            $msg = "Hak akses pada kategori \"{$groupName}\" berhasil dimatikan untuk jabatan {$role->name}.";
            if ($skippedProtected) {
                $msg .= ' (Izin keamanan utama Owner tetap dipertahankan aktif.)';
            }
            session()->flash('message', $msg);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function render(): View
    {
        if (! auth()->user()->can('view_roles') && ! auth()->user()->can('manage_roles')) {
            abort(403, 'Unauthorized action.');
        }

        $roles = Role::with(['permissions', 'users'])->get();
        $selectedRole = $this->selectedRoleId ? Role::with('permissions')->find($this->selectedRoleId) : $roles->first();

        $allPermissions = Permission::all();
        $totalPermissionsCount = $allPermissions->count();
        $rolePermissionNames = $selectedRole ? $selectedRole->permissions->pluck('name')->all() : [];

        $searchTerm = mb_strtolower(trim($this->searchPermission));

        // Enrich every permission with user-friendly Indonesian metadata
        $enriched = $allPermissions->map(function ($perm) use ($rolePermissionNames) {
            $meta = PermissionCatalog::describe($perm->name);
            $meta['active'] = in_array($perm->name, $rolePermissionNames, true);

            return $meta;
        });

        // Counts for quick filter badges
        $sensitiveActiveCount = $enriched->where('sensitive', true)->where('active', true)->count();
        $sensitiveTotalCount = $enriched->where('sensitive', true)->count();

        // Group order following PermissionCatalog::GROUP_META
        $groupOrder = array_keys(PermissionCatalog::GROUP_META);

        // Compute total active/total per group BEFORE search/status filter for accurate header badges
        $groupTotals = $enriched->groupBy('group')->map(fn (Collection $items) => [
            'active' => $items->where('active', true)->count(),
            'total' => $items->count(),
        ])->all();

        // Apply search & status filters
        $filtered = $enriched->filter(function (array $item) use ($searchTerm) {
            if ($this->statusFilter === 'active' && ! $item['active']) {
                return false;
            }
            if ($this->statusFilter === 'inactive' && $item['active']) {
                return false;
            }
            if ($this->statusFilter === 'sensitive' && ! $item['sensitive']) {
                return false;
            }

            if ($searchTerm !== '') {
                $haystack = mb_strtolower(
                    $item['label'].' '.$item['description'].' '.$item['group'].' '.$item['name'].' '.($item['badge'] ?? '')
                );

                return str_contains($haystack, $searchTerm);
            }

            return true;
        });

        // Group and sort by canonical business category order
        $groupedPermissions = $filtered
            ->groupBy('group')
            ->sortBy(function ($items, $groupName) use ($groupOrder) {
                $index = array_search($groupName, $groupOrder, true);

                return $index === false ? 999 : $index;
            });

        return view('livewire.admin.role-index', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'selectedRoleMeta' => $selectedRole ? PermissionCatalog::describeRole($selectedRole->name) : null,
            'groupedPermissions' => $groupedPermissions,
            'groupTotals' => $groupTotals,
            'totalPermissionsCount' => $totalPermissionsCount,
            'sensitiveActiveCount' => $sensitiveActiveCount,
            'sensitiveTotalCount' => $sensitiveTotalCount,
            'roleMetaMap' => $roles->mapWithKeys(fn ($r) => [$r->name => PermissionCatalog::describeRole($r->name)])->all(),
            'groupMetaMap' => collect(array_keys($groupedPermissions->all()))
                ->mapWithKeys(fn ($g) => [$g => PermissionCatalog::describeGroup($g)])
                ->all(),
        ]);
    }
}
