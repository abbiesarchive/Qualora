<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationTrackedMail;
use App\Models\Scholarship;
use App\Models\UserApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class UserApplicationController extends Controller
{
    /**
     * Log a scholarship application tracked by the user.
     */
    public function store(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:preparing,submitted,interview,accepted,rejected,withdrawn'],
            'applied_at' => ['required', 'date', 'before_or_equal:today'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $existingStatus = $request->user()->applications()
            ->where('scholarship_id', $scholarship->id)
            ->value('status');

        $application = $request->user()->applications()->updateOrCreate(
            ['scholarship_id' => $scholarship->id],
            $validated
        );

        if ($existingStatus === null || $existingStatus !== $application->status) {
            $application->loadMissing(['user', 'scholarship']);
            $this->sendApplicationMail($application, $existingStatus !== null);
        }

        return back()->with('status', __('Your scholarship application has been saved. You can now track announcement dates.'));
    }

    /**
     * Update application status or notes.
     */
    public function update(Request $request, UserApplication $application): RedirectResponse
    {
        if ($application->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:preparing,submitted,interview,accepted,rejected,withdrawn'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $previousStatus = $application->status;

        $application->update($validated);

        if ($previousStatus !== $application->status) {
            $application->loadMissing(['user', 'scholarship']);
            $this->sendApplicationMail($application, true);
        }

        return back()->with('status', __('Your application status has been updated.'));
    }

    /**
     * Remove a scholarship from tracking.
     */
    public function destroy(Request $request, UserApplication $application): RedirectResponse
    {
        if ($application->user_id !== $request->user()->id) {
            abort(403);
        }

        $application->delete();

        return back()->with('status', __('The scholarship has been removed from your application tracker.'));
    }

    /**
     * Send the confirmation / status update email AFTER the response, so a slow mail
     * server never makes the student wait, and a mail error never breaks the save.
     */
    private function sendApplicationMail(UserApplication $application, bool $isStatusUpdate): void
    {
        defer(function () use ($application, $isStatusUpdate): void {
            try {
                Mail::to($application->user->email)->send(new ApplicationTrackedMail($application, $isStatusUpdate));
            } catch (Throwable $e) {
                Log::warning('Failed to send application tracker email.', [
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
