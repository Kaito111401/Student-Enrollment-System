<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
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
}
