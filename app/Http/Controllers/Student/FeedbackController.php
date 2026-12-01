<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedbackRequest;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('student-dashboard/feedback');
    }

    public function store(FeedbackRequest $request): RedirectResponse
    {
        Feedback::create([
            'user_id' => $request->user()->id,
            'full_name' => $request->user()->name,
            'email' => $request->user()->email,
            ...$request->validated(),
        ]);

        return redirect()
            ->route('student.feedback.create')
            ->with('success', 'Thank you for sharing your feedback.');
    }
}
