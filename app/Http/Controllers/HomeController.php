<?php

namespace App\Http\Controllers;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\Wilayah;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_wilayah'    => Wilayah::where('level', 'desa')->count(),
            'total_peta'       => PetaWilkerstat::count(),
            'total_mfd'        => MasterFileDesa::count(),
            'total_subsls'     => MasterSubSls::distinct()->count('idsubsls'),
            'subsls_berpeta'   => PetaWilkerstat::distinct()->count('idsubsls'),
        ];

        // Peta yang terakhir diunggah, sebagai info "apa yang baru" di beranda
        $petaTerbaru = PetaWilkerstat::with('wilayah:id,nama_wilayah', 'uploader:id,name')
            ->latest()
            ->limit(5)
            ->get();

        return view('home.index', compact('stats', 'petaTerbaru'));
    }
}
