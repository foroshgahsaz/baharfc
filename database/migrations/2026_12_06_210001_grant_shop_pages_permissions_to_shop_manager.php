<?php

use App\Models\AdminRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_roles')) {
            return;
        }

        $role = AdminRole::query()->where('slug', 'shop_manager')->first();
        if ($role === null) {
            return;
        }

        $permissions = is_array($role->permissions) ? $role->permissions : [];
        $add = [
            'shop_pages.view',
            'shop_pages.create',
            'shop_pages.update',
            'shop_pages.delete',
        ];

        $role->update([
            'permissions' => array_values(array_unique(array_merge($permissions, $add))),
        ]);
    }

    public function down(): void
    {
        // Permissions are left in place on rollback.
    }
};