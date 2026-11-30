<?php

namespace App\Http\Controllers\Ai;

use App\Exceptions\GeminiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExplainScholarshipRequest;
use App\Models\Scholarship;
use App\Services\FitNoteService;
use Illuminate\Http\RedirectResponse;

class FitNoteController extends Controller
{
    /** POST /ai/fit-note: runs only when the student clicks the button. */
    public function __invoke(ExplainScholarshipRequest $request, FitNoteService $service): RedirectResponse
    {
        // The server loads the scholarship itself; nothing about it comes from the client.
        $scholarship = Scholarship::findOrFail($request->integer('scholarship_id'));
        $back = redirect()->to(route('scholarships.show', $scholarship).'#ai-fit-note');

        try {
            $service->generate($request->user(), $scholarship);
        } catch (GeminiException $e) {
            return $back->with('fit_note_error', $e->getMessage());
        }

        return $back;
    }
}
