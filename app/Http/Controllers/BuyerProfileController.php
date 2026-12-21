<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BuyerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $completedStats = $user->pesanan()
            ->where('status_pesanan', 'selesai')
            ->selectRaw('COUNT(*) AS completed_order_count, COALESCE(SUM(total_harga), 0) AS completed_spending')
            ->first();
        $pickup = config('warungtri.pickup');
        $whatsappNumber = preg_replace('/\D+/', '', (string) $pickup['phone']);

        if (str_starts_with($whatsappNumber, '0')) {
            $whatsappNumber = '62'.substr($whatsappNumber, 1);
        }

        return view('pembeli.profile.edit', [
            'user' => $user,
            'completedOrderCount' => (int) ($completedStats?->completed_order_count ?? 0),
            'completedSpending' => (float) ($completedStats?->completed_spending ?? 0),
            'pickup' => $pickup,
            'whatsappUrl' => $whatsappNumber !== '' ? 'https://wa.me/'.$whatsappNumber : null,
            'qrisEnabled' => filled(config('warungtri.payments.qris_code')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nama_panggilan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9]{10,13}$/'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey(), 'id_users'),
            ],
            'catatan_pengambilan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.required' => 'Nomor telepon wajib diisi.',
            'no_hp.regex' => 'Nomor telepon harus terdiri dari 10 sampai 13 digit angka.',
            'nama_panggilan.max' => 'Nama panggilan maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Alamat email harus menggunakan format yang valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'catatan_pengambilan.max' => 'Catatan pengambilan maksimal 500 karakter.',
        ]);

        $user->fill($validated);
        $user->save();

        return redirect()->route('pembeli.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function photo(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $path = $user->profile_photo_path;
        $expectedPrefix = 'profile-photos/'.$user->getKey().'/';

        abort_unless(
            is_string($path)
                && str_starts_with($path, $expectedPrefix)
                && Storage::disk('local')->exists($path),
            404
        );

        $response = response()->file(Storage::disk('local')->path($path));
        $response->setPrivate();
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'profile_photo' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'profile_photo.required' => 'Pilih foto profil terlebih dahulu.',
            'profile_photo.image' => 'File yang dipilih harus berupa gambar.',
            'profile_photo.mimes' => 'Foto profil harus berformat JPG, PNG, atau WEBP.',
            'profile_photo.extensions' => 'Ekstensi file foto harus JPG, PNG, atau WEBP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = $request->user();
        $newPath = $request->file('profile_photo')->store(
            'profile-photos/'.$user->getKey(),
            'local'
        );

        if (! is_string($newPath) || $newPath === '') {
            throw new RuntimeException('Foto profil gagal disimpan ke penyimpanan aplikasi.');
        }

        $previousPath = $user->profile_photo_path;
        $user->profile_photo_path = $newPath;
        $user->save();

        $userPhotoDirectory = 'profile-photos/'.$user->getKey().'/';

        if (
            is_string($previousPath)
            && str_starts_with($previousPath, $userPhotoDirectory)
            && $previousPath !== $newPath
            && ! Storage::disk('local')->delete($previousPath)
        ) {
            Log::warning('Previous buyer profile photo could not be deleted.', [
                'user_id' => $user->getKey(),
            ]);
        }

        return redirect()->route('pembeli.profile.edit')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'current_password.current_password' => 'Kata sandi lama tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.max' => 'Kata sandi baru maksimal 255 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->save();

        return redirect()->route('pembeli.profile.edit')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function updatePreferredPayment(Request $request): RedirectResponse
    {
        $availableMethods = ['tunai_saat_ambil'];

        if (filled(config('warungtri.payments.qris_code'))) {
            $availableMethods[] = 'qris';
        }

        $validated = $request->validate([
            'preferred_payment' => ['required', Rule::in($availableMethods)],
        ], [
            'preferred_payment.required' => 'Pilih metode pembayaran yang paling sering Anda gunakan.',
            'preferred_payment.in' => 'Metode pembayaran yang dipilih belum tersedia.',
        ]);

        $user = $request->user();
        $user->preferred_payment = $validated['preferred_payment'];
        $user->save();

        return redirect()->route('pembeli.profile.edit')
            ->with('status', 'Preferensi metode pembayaran berhasil disimpan.');
    }

    public function updateWhatsappPreference(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notify_whatsapp_ready' => ['required', 'boolean'],
        ], [
            'notify_whatsapp_ready.required' => 'Pilih status preferensi notifikasi.',
            'notify_whatsapp_ready.boolean' => 'Status preferensi notifikasi tidak valid.',
        ]);

        $user = $request->user();
        $user->notify_whatsapp_ready = $request->boolean('notify_whatsapp_ready');
        $user->save();

        $message = $user->notify_whatsapp_ready
            ? 'Preferensi tersimpan. Integrasi pengiriman notifikasi WhatsApp belum aktif.'
            : 'Preferensi notifikasi WhatsApp berhasil dinonaktifkan.';

        return redirect()->route('pembeli.profile.edit')->with('status', $message);
    }
}
