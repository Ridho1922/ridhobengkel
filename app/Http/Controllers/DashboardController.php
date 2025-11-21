<?php 

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gejala;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        if (!session('user_id')) {
            redirect('/')->send();
        }
    }

    public function index()
    {
        return view('dashboard');
    }

    public function pelanggan() 
    {
        $gejala = Gejala::all();
        return view('pelanggan', compact('gejala'));
    }

    public function proses(Request $request)
    {
        // Ambil gejala yang dipilih user
        $gejalaDipilih = $request->input('gejala', []);

        if (empty($gejalaDipilih)) {
            return redirect()->back()->with('error', 'Silakan pilih minimal satu gejala.');
        }

        // Ambil semua aturan dari database
        $aturan = DB::table('aturan')->get();

        // Proses Forward Chaining: cocokkan gejala user dengan aturan
        $hasilForward = collect($aturan)
            ->groupBy('kode_kerusakan')
            ->map(function ($group) use ($gejalaDipilih) {
                // Hitung berapa gejala yang cocok untuk tiap kerusakan
                $gejalaAturan = $group->pluck('kode_gejala')->toArray();
                $cocok = array_intersect($gejalaDipilih, $gejalaAturan);
                return [
                    'kode_kerusakan' => $group->first()->kode_kerusakan,
                    'total_gejala' => count($gejalaAturan),
                    'cocok' => count($cocok),
                    'persentase' => count($cocok) / count($gejalaAturan)
                ];
            })
            ->sortByDesc('persentase')
            ->first(); // ambil yang paling cocok

        if (!$hasilForward || $hasilForward['persentase'] == 0) {
            return view('hasil', [
                'gejalaDipilih' => $gejalaDipilih,
                'kerusakan' => null,
                'solusi' => null,
                'persentase' => 0
            ]);
        }

        // Ambil detail kerusakan dari tabel kerusakan
        $kerusakan = DB::table('kerusakan')
            ->where('kode_kerusakan', $hasilForward['kode_kerusakan'])
            ->first();

        // Simpan hasil ke tabel hasil
        DB::table('hasil')->insert([
            'kode_diagnosa' => 'D' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
            'gejala' => implode(',', $gejalaDipilih),
            'kerusakan' => $kerusakan->nama_kerusakan
        ]);

        return view('hasil', [
            'gejalaDipilih' => $gejalaDipilih,
            'kerusakan' => $kerusakan->nama_kerusakan,
            'solusi' => $kerusakan->solusi,
            'persentase' => round($hasilForward['persentase'] * 100, 2)
        ]);
    }
    
    public function mekanik() 
    {
        $hasil = DB::table('hasil')->get();
        return view('mekanik', compact('hasil'));
    }

    public function detailDiagnosa($id)
    {
        $hasil = DB::table('hasil')->where('id_hasil', $id)->first();

        if (!$hasil) {
            abort(404, 'Data diagnosa tidak ditemukan');
        }

        // Pecah gejala yang disimpan sebagai string (misal: "G01,G02,G03")
        $kodeGejala = explode(',', $hasil->gejala);

        // Ambil data gejala dan kerusakan
        $gejala = DB::table('gejala')
            ->whereIn('kode_gejala', $kodeGejala)
            ->get();

        $kerusakan = DB::table('kerusakan')
            ->where('nama_kerusakan', $hasil->kerusakan)
            ->first();

        return view('detail', compact('hasil', 'gejala', 'kerusakan'));
    }

}

?>