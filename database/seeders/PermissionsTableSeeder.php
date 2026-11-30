<?php

namespace Database\Seeders;

use App\Constants\AppPermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (AppPermission::all() as $permission) {
            // Seed the permission update of create using name
            $description = Str::of($permission)->replace('_', ' ')->convertCase(MB_CASE_TITLE);
            Permission::updateOrCreate(
                ['name' => $permission],
                ['description' => $description]
            );
        }
    }
}
