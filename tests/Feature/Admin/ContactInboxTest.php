<?php

namespace Tests\Feature\Admin;

use App\Enums\SubmissionStatus;
use App\Models\ContactSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_filter_read_update_status_and_delete_spam_submissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $newMsg = ContactSubmission::factory()->create([
            'name' => 'Alice Client',
            'subject' => 'Enterprise Proposal',
            'status' => SubmissionStatus::New,
        ]);

        $spamMsg = ContactSubmission::factory()->create([
            'name' => 'Spammer',
            'subject' => 'Spam Offer',
            'status' => SubmissionStatus::Spam,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contacts.index', ['status' => 'new']))
            ->assertOk()
            ->assertSee('Enterprise Proposal')
            ->assertDontSee('Spam Offer');

        // Viewing a new submission marks it as read
        $this->actingAs($admin)
            ->get(route('admin.contacts.show', $newMsg))
            ->assertOk()
            ->assertSee('Alice Client');

        $this->assertSame(SubmissionStatus::Read, $newMsg->fresh()->status);

        // Update status to replied
        $this->actingAs($admin)
            ->patch(route('admin.contacts.status', $newMsg), [
                'status' => SubmissionStatus::Replied->value,
            ])
            ->assertRedirect();

        $this->assertSame(SubmissionStatus::Replied, $newMsg->fresh()->status);

        // Delete spam submission
        $this->actingAs($admin)
            ->delete(route('admin.contacts.destroy', $spamMsg))
            ->assertRedirect(route('admin.contacts.index'));

        $this->assertDatabaseMissing('contact_submissions', ['id' => $spamMsg->id]);
    }

    public function test_editor_and_guest_cannot_access_contact_submissions(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $submission = ContactSubmission::factory()->create();

        // Guest redirected to login
        $this->get(route('admin.contacts.index'))->assertRedirect(route('login'));
        $this->get(route('admin.contacts.show', $submission))->assertRedirect(route('login'));

        // Editor forbidden
        $this->actingAs($editor)->get(route('admin.contacts.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.contacts.show', $submission))->assertForbidden();
        $this->actingAs($editor)->patch(route('admin.contacts.status', $submission), ['status' => 'read'])->assertForbidden();
        $this->actingAs($editor)->delete(route('admin.contacts.destroy', $submission))->assertForbidden();
    }
}
