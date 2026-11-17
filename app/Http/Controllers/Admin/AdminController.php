<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminService;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(): Response
    {
        return Inertia::render('admin-dashboard/dashboard', $this->adminService->getDashboardData());
    }
}
