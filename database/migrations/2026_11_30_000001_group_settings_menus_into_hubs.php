<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        // Keep existing IDs so role_menus & permissions remain intact.
        // 1. My Profile (id=83)
        DB::table('menus')->where('id', 83)->update([
            'sort_order' => 1,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        // 2. General Settings Hub (reuse Company Settings id=82)
        DB::table('menus')->where('id', 82)->update([
            'name' => 'General Settings',
            'icon' => 'fas fa-sliders-h',
            'sort_order' => 2,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        // 3. HR Policies & Compliance Hub (reuse Employee Policy Assignments id=144)
        DB::table('menus')->where('id', 144)->update([
            'name' => 'HR Policies & Compliance',
            'icon' => 'fas fa-file-shield',
            'sort_order' => 3,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        // 4. System & Maintenance Hub (reuse Notification Retention id=150)
        DB::table('menus')->where('id', 150)->update([
            'name' => 'System & Maintenance',
            'icon' => 'fas fa-tools',
            'sort_order' => 4,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        // Hide sub-items from sidebar (they remain accessible via the top Hub tabs)
        DB::table('menus')->whereIn('id', [81, 84, 143, 151, 162, 165])->update([
            'is_active' => 0,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')->where('id', 83)->update([
            'sort_order' => 1,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        DB::table('menus')->where('id', 82)->update([
            'name' => 'Company Settings',
            'icon' => 'fas fa-building',
            'sort_order' => 3,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        DB::table('menus')->where('id', 144)->update([
            'name' => 'Employee Policy Assignments',
            'icon' => 'fas fa-user-shield',
            'sort_order' => 6,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        DB::table('menus')->where('id', 150)->update([
            'name' => 'Notification Retention',
            'icon' => 'fas fa-bell-slash',
            'sort_order' => 7,
            'is_active' => 1,
            'updated_at' => now(),
        ]);

        DB::table('menus')->whereIn('id', [81, 84, 143, 151, 162, 165])->update([
            'is_active' => 1,
            'updated_at' => now(),
        ]);
    }
};

