<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedbackRequest;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('student-dashboard/feedback', [
            'fullName' => $request->user()->name,
            'email' => $request->user()->email,
        ]);
    }

    public function store(FeedbackRequest $request): RedirectResponse
    {
        Feedback::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('student.feedback.create')
            ->with('success', 'Thank you for sharing your feedback.');
    }
}
