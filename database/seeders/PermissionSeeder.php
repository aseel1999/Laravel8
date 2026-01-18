<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    private function addPermission($slug)
{
    return [
        'slug' => $slug,
        'created_at' => now(),
        'updated_at' => now(),
    ];
}
    public function run()
    {
        $permissions = [];

    // مجموعات الصلاحيات
    $groups = [
        'users' => ['view', 'create', 'edit', 'delete'],
        'roles' => ['view', 'create', 'edit', 'delete'],
        'admins' => ['view', 'create', 'edit', 'delete'],
        'orders' => ['view', 'create','editstatus'],
        'logs' => ['view'],
        'contacts' => ['view'],
        'emails' => ['send'],

    ];

    foreach ($groups as $entity => $actions) {
        foreach ($actions as $action) {
            $permissions[] = $this->addPermission($action . '_' . $entity);
        }
    }



    DB::table('permissions')->insert($permissions);

    $this->command->info('✅ تم إضافة ' . count($permissions) . ' صلاحية');
    }
}
