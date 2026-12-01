<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin-dashboard/feedback/index', [
            'feedbacks' => Feedback::query()->latest()->paginate(15),
        ]);
    }

    public function trash(): Response
    {
        $feedbacks = Feedback::onlyTrashed()
            ->with('deletedBy')
            ->latest('deleted_at')
            ->paginate(15)
            ->through(fn (Feedback $feedback) => [
                'id' => $feedback->id,
                'full_name' => $feedback->full_name,
                'email' => $feedback->email,
                'rating' => $feedback->rating,
                'comments' => $feedback->comments,
                'deleted_at' => $feedback->deleted_at?->toIso8601String(),
                'deleted_by_name' => $feedback->deleted_by_name ?? $feedback->deletedBy?->name,
            ]);

        return Inertia::render('admin-dashboard/feedback/trash', [
            'feedbacks' => $feedbacks,
        ]);
    }

    public function destroy(Request $request, Feedback $feedback): RedirectResponse
    {
        $feedback->forceFill([
            'deleted_by' => $request->user()->id,
            'deleted_by_name' => $request->user()->name,
        ])->save();
        $feedback->delete();

        return redirect()
            ->route('feedback.index')
            ->with('success', 'Feedback moved to trash. It will be permanently deleted after 7 days.');
    }

    public function restore(int $feedback): RedirectResponse
    {
        $feedback = Feedback::onlyTrashed()->findOrFail($feedback);
        $feedback->forceFill([
            'deleted_by' => null,
            'deleted_by_name' => null,
        ])->restore();

        return redirect()
            ->route('feedback.trash')
            ->with('success', 'Feedback restored.');
    }
}
