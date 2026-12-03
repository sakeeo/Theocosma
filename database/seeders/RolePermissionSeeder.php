<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const array PERMISSIONS = [
        'dashboard.view',
        'users.manage',
        'roles.manage',
        'pages.create',
        'pages.update',
        'pages.publish',
        'pages.delete',
        'posts.create',
        'posts.update',
        'posts.publish',
        'posts.delete',
        'categories.manage',
        'media.upload',
        'media.update',
        'media.delete',
        'menus.manage',
        'seo.manage_content',
        'seo.manage_technical',
        'settings.manage',
        'contacts.manage',
        'activity_logs.view',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $admin = Role::findOrCreate('Admin', 'web');
        $editor = Role::findOrCreate('Editor', 'web');

        $superAdmin->syncPermissions(self::PERMISSIONS);

        $admin->syncPermissions([
            'dashboard.view',
            'users.manage',
            'pages.create',
            'pages.update',
            'pages.publish',
            'pages.delete',
            'posts.create',
            'posts.update',
            'posts.publish',
            'posts.delete',
            'categories.manage',
            'media.upload',
            'media.update',
            'media.delete',
            'menus.manage',
            'seo.manage_content',
            'seo.manage_technical',
            'settings.manage',
            'contacts.manage',
            'activity_logs.view',
        ]);

        $editor->syncPermissions([
            'dashboard.view',
            'pages.create',
            'pages.update',
            'posts.create',
            'posts.update',
            'categories.manage',
            'media.upload',
            'media.update',
            'seo.manage_content',
        ]);
    }
}
