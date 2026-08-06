<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Seeds the roles defined in SRS Section 9. 'Guest' is intentionally
 * excluded — it represents an unauthenticated visitor, not a DB role.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'customer',
            'customer_support_agent',
            'inventory_manager',
            'catalog_manager',
            'delivery_coordinator',
            'store_admin',
            'super_admin',
            // 'vendor' is intentionally omitted — it belongs to the
            // Phase 7 multi-vendor expansion (Section 20), not Phase 1.
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
    }
}
