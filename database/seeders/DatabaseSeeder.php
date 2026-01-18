<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            PermissionSeeder::class,      // أولاً: الصلاحيات
            RolePermissionSeeder::class,  // ثالثاً: العلاقات
            AdminSeeder::class,           // أخيراً: المسؤولين
        ]);

        $this->command->info('🎉 تم تشغيل جميع السيدرات بنجاح!');
    }
}
