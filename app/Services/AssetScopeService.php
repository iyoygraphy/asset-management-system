<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AssetScopeService
{
    public function isEmployeeSelfServiceOnly(?User $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user || $user->hasRole('Super Admin')) {
            return false;
        }

        return $user->hasRole('Karyawan')
            && ! $user->hasAnyPermission(['assets.create', 'assets.edit', 'assets.delete', 'handover.create', 'audits.create']);
    }

    public function apply(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();
        if (! $user || $user->hasRole('Super Admin')) {
            return $query;
        }

        if ($this->isEmployeeSelfServiceOnly($user)) {
            $employeeId = $user->employee?->id;

            return $employeeId
                ? $query->where('employee_id', $employeeId)
                : $query->whereRaw('1 = 0');
        }

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }
        if ($user->department_id) {
            $query->where('department_id', $user->department_id);
        }
        if ($user->room_id) {
            $query->where('room_id', $user->room_id);
        }

        $categories = $user->assetCategoryScopes()->pluck('asset_categories.id');
        if ($categories->isNotEmpty()) {
            $query->whereIn('category_id', $categories);
        }

        return $query;
    }

    public function allows(Asset $asset, ?User $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user || $user->hasRole('Super Admin')) {
            return true;
        }

        if ($this->isEmployeeSelfServiceOnly($user)) {
            $employeeId = $user->employee?->id;

            return $employeeId !== null && (int) $asset->employee_id === (int) $employeeId;
        }

        if ($user->branch_id && (int) $asset->branch_id !== (int) $user->branch_id) {
            return false;
        }
        if ($user->department_id && (int) $asset->department_id !== (int) $user->department_id) {
            return false;
        }
        if ($user->room_id && (int) $asset->room_id !== (int) $user->room_id) {
            return false;
        }

        $categories = $user->assetCategoryScopes()->pluck('asset_categories.id');

        return $categories->isEmpty() || $categories->contains((int) $asset->category_id);
    }

    public function constrainInput(array $data, bool $creating = false, ?User $user = null): array
    {
        $user ??= auth()->user();
        if (! $user || $user->hasRole('Super Admin')) {
            return $data;
        }

        foreach (['branch_id', 'department_id', 'room_id'] as $field) {
            if ($user->$field) {
                if (! $creating && ! array_key_exists($field, $data)) {
                    continue;
                }
                if (! empty($data[$field]) && (int) $data[$field] !== (int) $user->$field) {
                    abort(403, 'Lokasi berada di luar scope akses Anda.');
                }
                $data[$field] = $user->$field;
            }
        }

        $categories = $user->assetCategoryScopes()->pluck('asset_categories.id');
        if ($categories->isNotEmpty() && ! $categories->contains((int) ($data['category_id'] ?? 0))) {
            abort(403, 'Kategori aset berada di luar scope akses Anda.');
        }

        return $data;
    }
}
