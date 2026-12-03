<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAndRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_create_update_and_assign_roles_to_users(): void
    {
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin);

        $indexResponse = $this->get(route('admin.users.index'));
        $indexResponse->assertOk();

        $createResponse = $this->post(route('admin.users.store'), [
            'name' => 'Jane Editor',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Editor',
            'is_active' => true,
        ]);

        $createResponse->assertRedirect(route('admin.users.index'));

        $createdUser = User::query()->where('email', 'jane@example.com')->firstOrFail();
        $this->assertTrue($createdUser->hasRole('Editor'));
        $this->assertTrue($createdUser->is_active);

        $updateResponse = $this->put(route('admin.users.update', $createdUser), [
            'name' => 'Jane Admin',
            'email' => 'jane@example.com',
            'role' => 'Admin',
            'is_active' => true,
        ]);

        $updateResponse->assertRedirect(route('admin.users.index'));

        $createdUser->refresh();
        $this->assertSame('Jane Admin', $createdUser->name);
        $this->assertTrue($createdUser->hasRole('Admin'));
        $this->assertFalse($createdUser->hasRole('Editor'));
    }

    public function test_admin_can_manage_editors_but_gets_403_for_admin_or_super_admin(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $otherAdmin = User::factory()->create(['is_active' => true]);
        $otherAdmin->assignRole('Admin');

        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $this->actingAs($admin);

        // Admin can create an Editor
        $this->post(route('admin.users.store'), [
            'name' => 'New Editor',
            'email' => 'new-editor@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Editor',
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        // Admin cannot create an Admin or Super Admin
        $this->post(route('admin.users.store'), [
            'name' => 'Blocked Admin',
            'email' => 'blocked-admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Admin',
            'is_active' => true,
        ])->assertForbidden();

        $this->post(route('admin.users.store'), [
            'name' => 'Blocked Super Admin',
            'email' => 'blocked-sa@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Super Admin',
            'is_active' => true,
        ])->assertForbidden();

        // Admin can edit and update an Editor
        $this->get(route('admin.users.edit', $editor))->assertOk();
        $this->put(route('admin.users.update', $editor), [
            'name' => 'Updated Editor',
            'email' => $editor->email,
            'role' => 'Editor',
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        // Admin cannot promote Editor to Admin
        $this->put(route('admin.users.update', $editor), [
            'name' => 'Promoted Editor',
            'email' => $editor->email,
            'role' => 'Admin',
            'is_active' => true,
        ])->assertForbidden();

        // Admin cannot edit, update, or delete another Admin or Super Admin
        $this->get(route('admin.users.edit', $otherAdmin))->assertForbidden();
        $this->put(route('admin.users.update', $otherAdmin), [
            'name' => 'Hacked Admin',
            'email' => $otherAdmin->email,
            'role' => 'Editor',
            'is_active' => false,
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $otherAdmin))->assertForbidden();

        $this->get(route('admin.users.edit', $superAdmin))->assertForbidden();
        $this->put(route('admin.users.update', $superAdmin), [
            'name' => 'Hacked SA',
            'email' => $superAdmin->email,
            'role' => 'Editor',
            'is_active' => false,
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $superAdmin))->assertForbidden();

        // Admin can delete an Editor
        $this->delete(route('admin.users.destroy', $editor))
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $editor->id]);
    }

    public function test_user_cannot_deactivate_or_delete_self(): void
    {
        $superAdminA = User::factory()->create(['is_active' => true]);
        $superAdminA->assignRole('Super Admin');

        $superAdminB = User::factory()->create(['is_active' => true]);
        $superAdminB->assignRole('Super Admin');

        $this->actingAs($superAdminA);

        // Even with another active Super Admin present, self-deactivation is rejected
        $deactivateResponse = $this->from(route('admin.users.edit', $superAdminA))
            ->put(route('admin.users.update', $superAdminA), [
                'name' => $superAdminA->name,
                'email' => $superAdminA->email,
                'role' => 'Super Admin',
                'is_active' => false,
            ]);

        $deactivateResponse->assertSessionHasErrors('is_active');
        $this->assertTrue($superAdminA->fresh()->is_active);

        // Self-deletion is also rejected
        $deleteResponse = $this->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $superAdminA));

        $deleteResponse->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $superAdminA->id]);
    }

    public function test_cannot_deactivate_delete_or_demote_last_active_super_admin(): void
    {
        $onlySuperAdmin = User::factory()->create(['is_active' => true]);
        $onlySuperAdmin->assignRole('Super Admin');

        // An inactive Super Admin must not count as an active Super Admin
        $inactiveSuperAdmin = User::factory()->create(['is_active' => false]);
        $inactiveSuperAdmin->assignRole('Super Admin');

        $this->actingAs($onlySuperAdmin);

        // Cannot demote the only active Super Admin
        $demoteResponse = $this->from(route('admin.users.edit', $onlySuperAdmin))
            ->put(route('admin.users.update', $onlySuperAdmin), [
                'name' => $onlySuperAdmin->name,
                'email' => $onlySuperAdmin->email,
                'role' => 'Admin',
                'is_active' => true,
            ]);

        $demoteResponse->assertSessionHasErrors('role');
        $this->assertTrue($onlySuperAdmin->fresh()->hasRole('Super Admin'));

        // Cannot deactivate the only active Super Admin
        $deactivateResponse = $this->from(route('admin.users.edit', $onlySuperAdmin))
            ->put(route('admin.users.update', $onlySuperAdmin), [
                'name' => $onlySuperAdmin->name,
                'email' => $onlySuperAdmin->email,
                'role' => 'Super Admin',
                'is_active' => false,
            ]);

        $deactivateResponse->assertSessionHasErrors('is_active');
        $this->assertTrue($onlySuperAdmin->fresh()->is_active);

        // Cannot delete the only active Super Admin
        $deleteResponse = $this->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $onlySuperAdmin));

        $deleteResponse->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $onlySuperAdmin->id]);
    }

    public function test_editor_gets_403_on_users_and_roles_endpoints(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $otherEditor = User::factory()->create(['is_active' => true]);
        $otherEditor->assignRole('Editor');

        $editorRole = Role::findByName('Editor');

        $this->actingAs($editor);

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.users.create'))->assertForbidden();
        $this->post(route('admin.users.store'), [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Editor',
            'is_active' => true,
        ])->assertForbidden();
        $this->get(route('admin.users.edit', $otherEditor))->assertForbidden();
        $this->put(route('admin.users.update', $otherEditor), [
            'name' => 'Nope',
            'email' => $otherEditor->email,
            'role' => 'Editor',
            'is_active' => true,
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $otherEditor))->assertForbidden();

        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->put(route('admin.roles.update', $editorRole), [
            'permissions' => ['dashboard.view'],
        ])->assertForbidden();
    }

    public function test_super_admin_can_toggle_granular_permissions_on_editor_role(): void
    {
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        $editorRole = Role::findByName('Editor');

        $this->actingAs($superAdmin);

        $this->get(route('admin.roles.index'))->assertOk();

        $response = $this->put(route('admin.roles.update', $editorRole), [
            'permissions' => [
                'dashboard.view',
                'posts.create',
                'posts.update',
                'posts.publish',
            ],
        ]);

        $response->assertRedirect(route('admin.roles.index'));

        $editorRole->refresh();
        $this->assertTrue($editorRole->hasPermissionTo('posts.publish'));
        $this->assertTrue($editorRole->hasPermissionTo('posts.create'));
        $this->assertFalse($editorRole->hasPermissionTo('pages.delete'));
    }
}
