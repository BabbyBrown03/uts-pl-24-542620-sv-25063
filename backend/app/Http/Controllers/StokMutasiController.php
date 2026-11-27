<?php

namespace App\Http\Controllers;

use App\Http\Requests\StokMutasiRequest;
use App\Models\Barang;
use App\Models\StokMutasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StokMutasiController extends Controller
{
    public function store(StokMutasiRequest $request): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $barang = Barang::where('id', $validated['barang_id'])->lockForUpdate()->firstOrFail();

            if ($validated['tipe'] === 'keluar' && $barang->stok < $validated['jumlah']) {
                Log::warning('Stok keluar ditolak karena stok tidak mencukupi', [
                    'user_id' => auth()->id(),
                    'action' => 'POST /api/stok-mutasi',
                    'alasan' => 'stok_tidak_mencukupi',
                    'barang_id' => $barang->id,
                    'stok_tersedia' => $barang->stok,
                    'jumlah_diminta' => $validated['jumlah'],
                ]);

                throw new \Illuminate\Validation\ValidationException(
                    \Illuminate\Support\Facades\Validator::make(
                        $validated,
                        ['jumlah' => 'required'],
                        ['jumlah' => 'Stok tidak mencukupi untuk keluar sebanyak '.$validated['jumlah'].' unit.']
                    )
                );
            }

            if ($validated['tipe'] === 'masuk') {
                $barang->increment('stok', $validated['jumlah']);
            } else {
                $barang->decrement('stok', $validated['jumlah']);
            }

            $barang->save();

            StokMutasi::create([
                'barang_id' => $barang->id,
                'tipe' => $validated['tipe'],
                'jumlah' => $validated['jumlah'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            Log::info('Mutasi stok berhasil dicatat', [
                'user_id' => auth()->id(),
                'action' => 'POST /api/stok-mutasi',
                'barang_id' => $barang->id,
                'tipe' => $validated['tipe'],
                'jumlah' => $validated['jumlah'],
                'alasan' => 'mutasi_stok_berhasil_dicatat',
            ]);
        });

        return response()->json([
            'message' => 'Mutasi stok berhasil dicatat.',
            'data' => [
                'barang_id' => $validated['barang_id'],
                'tipe' => $validated['tipe'],
                'jumlah' => $validated['jumlah'],
                'keterangan' => $validated['keterangan'] ?? null,
            ],
        ], 201);
    }

    public function index(): JsonResponse
    {
        $mutasi = StokMutasi::with('barang')->latest()->get();

        return response()->json([
            'message' => 'Daftar mutasi stok.',
            'data' => $mutasi,
        ], 200);
    }
}