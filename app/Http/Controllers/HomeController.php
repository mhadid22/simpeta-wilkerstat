<?php

namespace App\Http\Controllers;

use App\Models\MasterFileDesa;
use App\Models\PetaWilkerstat;
use App\Models\SampelKegiatan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'total_wilayah'    => Wilayah::where('level', 'desa')->count(),
            'total_peta'       => PetaWilkerstat::count(),
            'total_mfd'        => MasterFileDesa::count(),
            'sampel_saya'      => $user->isOperator()
                ? SampelKegiatan::where('user_id', $user->id)->count()
                : SampelKegiatan::count(),
        ];

        // Peta yang terakhir diunggah, sebagai info "apa yang baru" di beranda
        $petaTerbaru = PetaWilkerstat::with('wilayah', 'uploader')
            ->latest()
            ->limit(5)
            ->get();

        return view('home.index', compact('stats', 'petaTerbaru'));
    }
}
