<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Report;
use App\Models\Category;

class DashboardController extends Controller
{
    public function index(){
        $totalReports = Report::count();

        $pendingReports = Report::where('status', 'pending')->count();
        $processReports = Report::where('status', 'process')->count();
        $doneReports = Report::where('status', 'done')->count();

        $statusCounts = Report::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusLabels = ['pending', 'process', 'done'];

        $statusValues = collect($statusLabels)->map(
            fn ($status) => $statusCounts->get($status, 0)
        );

        $categories = Category::withCount('reports')
            ->orderByDesc('reports_count')
            ->get();

        $categoryLabels = $categories->pluck('name');
        $categoryValues = $categories->pluck('reports_count');

        $latestReports = Report::with(['category', 'user'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.index', compact(
            'totalReports',
            'pendingReports',
            'processReports',
            'doneReports',
            'statusLabels',
            'statusValues',
            'categoryLabels',
            'categoryValues',
            'latestReports'
        ));
    
    }



    
}
