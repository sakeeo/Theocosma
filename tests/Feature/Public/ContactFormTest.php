<?php

namespace Tests\Feature\Public;

use App\Enums\SubmissionStatus;
use App\Models\ContactSubmission;
use App\Notifications\NewContactSubmissionNotification;
use App\Settings\CompanySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Spatie\Honeypot\EncryptedTime;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('honeypot.randomize_name_field_name', false);
    }

    public function test_valid_contact_submission_is_stored_with_new_status_and_queues_email_notification(): void
    {
        Notification::fake();

        $companySettings = app(CompanySettings::class);
        $companySettings->company_email = 'inbox@company.test';
        $companySettings->save();

        $response = $this->post(route('public.contact.submit'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '+628123456789',
            'company' => 'PT Maju Jaya',
            'subject' => 'Project Inquiry',
            'message' => 'We would like to discuss a new corporate website.',
            'my_name' => '',
            'valid_from' => (string) EncryptedTime::create(now()->subSeconds(5)),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('contact_success');

        $submission = ContactSubmission::query()->first();
        $this->assertNotNull($submission);
        $this->assertSame('Budi Santoso', $submission->name);
        $this->assertSame('budi@example.com', $submission->email);
        $this->assertSame(SubmissionStatus::New, $submission->status);

        Notification::assertSentTo(
            new AnonymousNotifiable,
            NewContactSubmissionNotification::class,
            fn (NewContactSubmissionNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'inbox@company.test'
                && $notification->submission->id === $submission->id
        );
    }

    public function test_honeypot_filled_submission_is_rejected_and_not_stored(): void
    {
        Notification::fake();

        $response = $this->post(route('public.contact.submit'), [
            'name' => 'Spam Bot',
            'email' => 'bot@spam.test',
            'subject' => 'Buy Cheap Stuff',
            'message' => 'Click here now!',
            'my_name' => 'i-am-a-bot',
            'valid_from' => (string) EncryptedTime::create(now()->subSeconds(5)),
        ]);

        // BlankPageResponder returns 200 with empty body and does not execute controller
        $response->assertOk();
        $this->assertDatabaseCount('contact_submissions', 0);
        Notification::assertNothingSent();
    }

    public function test_fourth_submission_within_10_minutes_from_same_ip_is_rate_limited_429(): void
    {
        Notification::fake();

        $payload = [
            'name' => 'Rate Limit Tester',
            'email' => 'tester@example.com',
            'subject' => 'Hello',
            'message' => 'Testing rate limit.',
            'my_name' => '',
            'valid_from' => (string) EncryptedTime::create(now()->subSeconds(5)),
        ];

        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
                ->post(route('public.contact.submit'), $payload)
                ->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
            ->post(route('public.contact.submit'), $payload)
            ->assertStatus(429);

        $this->assertDatabaseCount('contact_submissions', 3);
    }
}
