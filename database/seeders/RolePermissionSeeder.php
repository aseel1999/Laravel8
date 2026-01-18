<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Role::truncate();
        Permission::truncate();
        DB::table('role_permissions')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $permissions = [

            'view_users', 'create_users', 'edit_users', 'delete_users',


            'view_roles', 'create_roles', 'edit_roles', 'delete_roles',


            'view_admins', 'create_admins', 'edit_admins', 'delete_admins',


            'view_orders', 'editstatus_orders','create_orders',


            'view_logs',


            'view_contacts',

            'send_emails',


        ];
        foreach ($permissions as $slug) {
            Permission::firstOrCreate(['slug' => $slug]);
        }
        $roles = [
            [
                'slug' => 'super_admin',
                'display_name' => 'Super Administrator'
            ],
            [
                'slug' => 'admin',
                'display_name' => 'Administrator'
            ],
            [
                'slug' => 'editor',
                'display_name' => 'Editor'
            ],
            [
                'slug' => 'author',
                'display_name' => 'Author'
            ],
            [
                'slug' => 'subscriber',
                'display_name' => 'Subscriber'
            ],
        ];
        foreach ($roles as $roleData) {
            Role::firstOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );
            }
            $superAdmin = Role::where('slug', 'super_admin')->first();
                  if ($superAdmin) {
                          $allPermissions = Permission::all();
                        $superAdmin->permissions()->attach($allPermissions);
                           }
             $this->command->info('✅ تم إنشاء ' . count($permissions) . ' صلاحية');
             $this->command->info('✅ تم إنشاء ' . count($roles) . ' دور');
             $this->command->info('✅ تم إعطاء كل الصلاحيات للسوبر أدمن');


    }
}
