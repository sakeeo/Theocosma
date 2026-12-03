<?php

namespace App\Http\Controllers\Public;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactSubmissionRequest;
use App\Models\ContactSubmission;
use App\Notifications\NewContactSubmissionNotification;
use App\Settings\CompanySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function submit(ContactSubmissionRequest $request, CompanySettings $companySettings): RedirectResponse
    {
        $validated = $request->validated();

        $submission = ContactSubmission::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => SubmissionStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($companySettings->company_email !== null && trim($companySettings->company_email) !== '') {
            Notification::route('mail', trim($companySettings->company_email))
                ->notify(new NewContactSubmissionNotification($submission));
        }

        return back()->with('contact_success', 'Thank you! Your message has been received and our team will respond shortly.');
    }
}
