<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ContactSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ContactSubmission::class);

        return $this->renderInbox($request, null);
    }

    public function show(Request $request, ContactSubmission $submission): View
    {
        Gate::authorize('view', $submission);

        if ($submission->status === SubmissionStatus::New) {
            $submission->update([
                'status' => SubmissionStatus::Read,
                'read_at' => now(),
            ]);
        }

        return $this->renderInbox($request, $submission);
    }

    public function updateStatus(Request $request, ContactSubmission $submission): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(SubmissionStatus::class)],
        ]);

        $newStatus = SubmissionStatus::from((string) $validated['status']);

        $submission->update([
            'status' => $newStatus,
            'read_at' => $newStatus === SubmissionStatus::New ? null : ($submission->read_at ?? now()),
        ]);

        activity('contacts')
            ->causedBy($request->user())
            ->performedOn($submission)
            ->withProperties(['status' => $newStatus->value])
            ->log('status_updated');

        return redirect()
            ->route('admin.contacts.show', $submission)
            ->with('status', 'Submission status updated.');
    }

    public function destroy(Request $request, ContactSubmission $submission): RedirectResponse
    {
        Gate::authorize('delete', $submission);

        activity('contacts')
            ->causedBy($request->user())
            ->performedOn($submission)
            ->log('deleted');

        $submission->delete();

        return redirect()
            ->route('admin.contacts.index')
            ->with('status', 'Contact submission deleted.');
    }

    private function renderInbox(Request $request, ?ContactSubmission $selected): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $submissions = ContactSubmission::query()
            ->when(
                in_array($statusFilter, array_map(static fn (SubmissionStatus $s): string => $s->value, SubmissionStatus::cases()), true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => ContactSubmission::query()->count(),
            'new' => ContactSubmission::query()->where('status', SubmissionStatus::New)->count(),
            'read' => ContactSubmission::query()->where('status', SubmissionStatus::Read)->count(),
            'replied' => ContactSubmission::query()->where('status', SubmissionStatus::Replied)->count(),
            'spam' => ContactSubmission::query()->where('status', SubmissionStatus::Spam)->count(),
        ];

        return view('admin.contact-submissions.index', [
            'submissions' => $submissions,
            'selected' => $selected ?? $submissions->first(),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'counts' => $counts,
        ]);
    }
}
