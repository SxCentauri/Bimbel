<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\Hasil;
use App\Models\ViolationEvent;
use Illuminate\Http\Request;

class UjianController extends Controller
{
    /**
     * Menampilkan daftar ujian (Tabel Utama)
     */
    public function index(Request $request)
    {
        $query = Ujian::query();

        // Fitur Pencarian
        if ($request->has('q') && $request->q != '') {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('nama_ujian', 'like', "%{$search}%")
                  ->orWhere('mapel', 'like', "%{$search}%")
                  ->orWhere('kelas', 'like', "%{$search}%");
            });
        }

        // Pagination 10 data per halaman
        $ujians = $query->latest()->paginate(10);
        $ujians->appends(['q' => $request->q]);

        return view('admin.ujian.index', compact('ujians'));
    }

    /**
     * Form Tambah Ujian Baru
     */
    public function create()
    {
        return view('admin.ujian.create');
    }

    /**
     * Simpan Data Ujian Baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_ujian'      => 'required|string|max:255',
            'mapel'           => 'required|string|max:100',
            'kelas'           => 'required|string|max:50',
            'waktu_mulai'     => 'required|date',
            'waktu_selesai'   => 'required|date|after:waktu_mulai',
            'deskripsi'       => 'nullable|string',
        ]);

        Ujian::create([
            'nama_ujian'      => $request->nama_ujian,
            'mapel'           => $request->mapel,
            'kelas'           => $request->kelas,
            'deskripsi'       => $request->deskripsi,
            'waktu_mulai'     => $request->waktu_mulai,
            'waktu_selesai'   => $request->waktu_selesai,
            'acak_soal'       => $request->has('acak_soal') ? 1 : 0,
            'acak_jawaban'    => $request->has('acak_jawaban') ? 1 : 0,
            'tampilkan_hasil' => $request->has('tampilkan_hasil') ? 1 : 0,
        ]);

        return redirect()->route('admin.ujian.index')
            ->with('success', 'Ujian berhasil dibuat!');
    }

    /**
     * Lihat Detail Ujian & Daftar Soalnya
     */
    public function show($id)
    {
        // Mengambil ujian beserta soal-soalnya
        $ujian = Ujian::with('soals')->findOrFail($id);
        
        return view('admin.ujian.show', compact('ujian'));
    }

    /**
     * Form Edit Ujian
     */
    public function edit($id)
    {
        $ujian = Ujian::findOrFail($id);
        return view('admin.ujian.edit', compact('ujian'));
    }

    /**
     * Update Data Ujian
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_ujian'      => 'required|string|max:255',
            'mapel'           => 'required|string|max:100',
            'kelas'           => 'required|string|max:50',
            'waktu_mulai'     => 'required|date',
            'waktu_selesai'   => 'required|date|after:waktu_mulai',
            'deskripsi'       => 'nullable|string',
        ]);

        $ujian = Ujian::findOrFail($id);

        $ujian->update([
            'nama_ujian'      => $request->nama_ujian,
            'mapel'           => $request->mapel,
            'kelas'           => $request->kelas,
            'deskripsi'       => $request->deskripsi,
            'waktu_mulai'     => $request->waktu_mulai,
            'waktu_selesai'   => $request->waktu_selesai,
            'acak_soal'       => $request->has('acak_soal') ? 1 : 0,
            'acak_jawaban'    => $request->has('acak_jawaban') ? 1 : 0,
            'tampilkan_hasil' => $request->has('tampilkan_hasil') ? 1 : 0,
        ]);

        return redirect()->route('admin.ujian.index')
            ->with('success', 'Data ujian diperbarui!');
    }

    /**
     * Hapus Ujian
     */
    public function destroy($id)
    {
        $ujian = Ujian::findOrFail($id);
        
        // Hapus ujian (Otomatis hapus soal jika di database diset ON DELETE CASCADE)
        $ujian->delete();

        return redirect()->route('admin.ujian.index')
            ->with('success', 'Ujian berhasil dihapus.');
    }

    /**
     * Menampilkan Halaman Hasil / Nilai Peserta (Sesuai Route admin.ujian.hasil)
     */
    public function hasil($id)
    {
        $ujian = Ujian::findOrFail($id);
        
        // Ambil data hasil, relasi ke user(siswa), urutkan nilai tertinggi
        // Pastikan Model 'Hasil' sudah ada dan berelasi
        $hasils = Hasil::where('ujian_id', $id)
                    ->with('user') 
                    ->orderBy('skor', 'desc')
                    ->get();

        return view('admin.ujian.hasil', compact('ujian', 'hasils'));
    }

    /**
     * Reset / Hapus Hasil Ujian Siswa Tertentu (Sesuai Route admin.hasil.reset)
     */
    public function reset($id)
    {
        // Cari data hasil berdasarkan ID Hasil (Bukan ID Ujian)
        $hasil = Hasil::findOrFail($id);
        
        $hasil->delete();

        return back()->with('success', 'Nilai peserta berhasil direset. Siswa dapat mengerjakan ulang.');
    }

    public function violationLog($ujianId, $userId)
    {
        $ujian = Ujian::findOrFail($ujianId);
        $events = ViolationEvent::where('ujian_id', $ujianId)
            ->where('user_id', $userId)
            ->orderBy('received_at', 'asc')
            ->get();

        $user = \App\Models\User::findOrFail($userId);

        return view('admin.ujian.violation-log', compact('ujian', 'user', 'events'));
    }
}