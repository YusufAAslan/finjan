<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached roles/permissions so changes are picked up immediately
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // ── 1. Permissions ─────────────────────────────────────────────────────
        $permissions = [
            // Admin dashboard access
            'view-dashboard',

            // Full user account management (admin only)
            'manage-users',

            // Edit member profiles, adjust loyalty points (admin + staff)
            'manage-members',

            // CRUD products and categories (admin + staff)
            'manage-products',

            // Adjust member loyalty points (admin + staff)
            'adjust-points',

            // View own loyalty history and rewards (all authenticated roles)
            'view-loyalty',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // ── 2. Roles ───────────────────────────────────────────────────────────

        /** Admin – unrestricted access to every feature */
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        /** Staff – can manage day-to-day operations but cannot manage user accounts */
        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        $staff->syncPermissions([
            'view-dashboard',
            'manage-members',
            'manage-products',
            'adjust-points',
            'view-loyalty',
        ]);

        /** Member – access limited to the loyalty club area */
        $member = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
        $member->syncPermissions(['view-loyalty']);

        // ── 3. Assign Spatie roles to all existing users ───────────────────────
        // We derive the Spatie role from the existing `role` column so the seeder
        // is safe to run even when new users have been added since the last seed.
        User::all()->each(function (User $user) {
            $spatieRole = match ($user->role) {
                'admin'  => 'admin',
                'staff'  => 'staff',
                default  => 'member',
            };

            // syncRoles replaces any previously assigned roles — idempotent.
            $user->syncRoles([$spatieRole]);
        });

        $this->command->info('✅  Roles & permissions seeded and assigned to all existing users.');
    }
}
