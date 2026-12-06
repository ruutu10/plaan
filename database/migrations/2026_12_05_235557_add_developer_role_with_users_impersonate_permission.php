<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Whoever builds and fixes the application: they may sign in as anybody
     * else to see the system the way that person sees it. Reaching the
     * account to do it from is account management, so the role carries that
     * too. Nobody holds it until a technician grants it by hand.
     *
     * @var array<int, string>
     */
    private const DEVELOPER_PERMISSIONS = [
        User::IMPERSONATE_PERMISSION,
        User::MANAGE_PERMISSION,
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => User::IMPERSONATE_PERMISSION]);

        Role::firstOrCreate(['name' => 'developer'])->givePermissionTo(self::DEVELOPER_PERMISSIONS);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Deleting the permission takes it off the role with it.
        Permission::where('name', User::IMPERSONATE_PERMISSION)->delete();
        Role::where('name', 'developer')->delete();
    }
};
