<?php

namespace App\Http\Controllers;

use App\Models\Report;

class HomeController extends Controller
{
    public function index()
    {
        $ringkasan = [
            'total' => Report::count(),
            'diproses' => Report::where('status', 'process')->count(),
            'selesai' => Report::where('status', 'done')->count(),
        ];

        return view('home', compact('ringkasan'));
    }

    public function profil()
    {
        return view('profil');
    }

    public function laporan()
    {
        return view('laporan');
    }
}
