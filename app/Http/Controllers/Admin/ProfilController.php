<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanToko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        $storeSettings = PengaturanToko::query()->first();

        return view('pemilik.profil.index', [
            'admin' => $request->user(),
            'pickup' => config('warungtri.pickup'),
            'qrisEnabled' => filled(config('warungtri.payments.qris_code')),
            'storeSettings' => $storeSettings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user();

        if ($request->filled('nama_toko')) {
            $storeValidated = $request->validate([
                'nama_toko' => ['required', 'string', 'max:100'],
                'alamat_toko' => ['required', 'string', 'max:1000'],
                'jam_operasional' => ['required', 'string', 'max:100'],
                'telepon_toko' => ['required', 'string', 'max:20'],
                'map_url' => ['nullable', 'url', 'max:1000'],
                'kode_qris' => ['nullable', 'string', 'max:1000'],
            ]);

            $settings = PengaturanToko::query()->updateOrCreate(['id' => 1], [
                'nama_toko' => $storeValidated['nama_toko'],
                'alamat' => $storeValidated['alamat_toko'],
                'jam_operasional' => $storeValidated['jam_operasional'],
                'telepon' => $storeValidated['telepon_toko'],
                'map_url' => $storeValidated['map_url'] ?? null,
                'kode_qris' => $storeValidated['kode_qris'] ?: null,
            ]);

            config([
                'warungtri.pickup.name' => $settings->nama_toko,
                'warungtri.pickup.address' => $settings->alamat,
                'warungtri.pickup.hours' => $settings->jam_operasional,
                'warungtri.pickup.phone' => $settings->telepon,
                'warungtri.pickup.map_url' => $settings->map_url ?: config('warungtri.pickup.map_url'),
                'warungtri.payments.qris_code' => $settings->kode_qris ?: null,
            ]);

            return redirect()->route('pemilik.profil.edit')
                ->with('status', 'Pengaturan toko berhasil diperbarui.');
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->getKey(), 'id_users')],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/'],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'nama.required' => 'Nama pemilik wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10–13 digit.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $admin->nama = $validated['nama'];
        $admin->email = $validated['email'];
        $admin->no_hp = $validated['no_hp'];

        if (! empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return redirect()->route('pemilik.profil.edit')
            ->with('status', 'Profil Admin dan keamanan akun berhasil diperbarui.');
    }
}
