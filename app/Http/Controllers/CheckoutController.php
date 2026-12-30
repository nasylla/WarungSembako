<?php

namespace App\Http\Controllers;

use App\Models\DetailKeranjang;
use App\Models\DetailPesanan;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Services\MidtransPaymentService;
use App\Support\Money;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function create(Request $request, MidtransPaymentService $midtrans): View
    {
        $cart = Keranjang::with('detailKeranjang.produk.kategori')
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->first();

        return view('pembeli.checkout.create', [
            'cart' => $cart,
            'qrisEnabled' => $midtrans->isConfigured(),
            'pickup' => config('warungtri.pickup'),
        ]);
    }

    public function store(Request $request, MidtransPaymentService $midtrans): RedirectResponse
    {
        $availableMethods = ['tunai_saat_ambil'];

        if ($midtrans->isConfigured()) {
            $availableMethods[] = 'qris';
        }

        $validated = $request->validate([
            'nama_pengambil' => ['required', 'string', 'max:100'],
            'no_hp_pengambil' => ['required', 'string', 'max:25', 'regex:/^[0-9+().\-\s]{8,25}$/'],
            'catatan_pesanan' => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['required', Rule::in($availableMethods)],
        ], [
            'nama_pengambil.required' => 'Nama lengkap pemesan wajib diisi.',
            'nama_pengambil.max' => 'Nama pemesan maksimal 100 karakter.',
            'no_hp_pengambil.required' => 'Nomor WhatsApp atau kontak aktif wajib diisi.',
            'no_hp_pengambil.regex' => 'Nomor kontak harus berisi 8 hingga 25 karakter angka atau format nomor telepon yang valid.',
            'no_hp_pengambil.max' => 'Nomor kontak maksimal 25 karakter.',
            'catatan_pesanan.max' => 'Catatan untuk warung maksimal 500 karakter.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran yang dipilih belum tersedia.',
        ]);
        $userId = (int) $request->user()->getAuthIdentifier();

        $order = DB::transaction(function () use ($validated, $userId): Pesanan {
            $cart = Keranjang::where('id_users', $userId)->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'keranjang' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $items = DetailKeranjang::where('id_keranjang', $cart->getKey())
                ->orderBy('id_produk')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'keranjang' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $products = Produk::whereIn('id_produk', $items->pluck('id_produk')->unique())
                ->orderBy('id_produk')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_produk');

            foreach ($items->groupBy('id_produk') as $productId => $productItems) {
                $product = $products->get($productId);
                $requestedQuantity = (int) $productItems->sum('jumlah');

                if (! $product || $product->stok < $requestedQuantity) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Stok salah satu produk berubah. Periksa kembali keranjang Anda.',
                    ]);
                }
            }

            $totalCents = 0;
            $lineCents = [];

            foreach ($items as $item) {
                $product = $products->get($item->id_produk);

                $unitCents = Money::toCents($product->harga);
                $subtotalCents = $unitCents * (int) $item->jumlah;
                $lineCents[$item->getKey()] = [$unitCents, $subtotalCents];
                $totalCents += $subtotalCents;
            }

            if (
                $validated['metode_pembayaran'] === 'qris'
                && ($totalCents <= 0 || $totalCents % 100 !== 0)
            ) {
                throw ValidationException::withMessages([
                    'metode_pembayaran' => 'Pembayaran QRIS harus memiliki total positif dalam kelipatan rupiah penuh.',
                ]);
            }

            $order = Pesanan::create([
                'id_users' => $userId,
                'tanggal_pesanan' => now(),
                'total_harga' => Money::fromCents($totalCents),
                'status_pesanan' => 'menunggu_diproses',
                'nama_pengambil' => $validated['nama_pengambil'],
                'no_hp_pengambil' => $validated['no_hp_pengambil'],
                'catatan_pesanan' => $validated['catatan_pesanan'] ?? null,
            ]);

            foreach ($items as $item) {
                $product = $products->get($item->id_produk);
                [$unitCents, $subtotalCents] = $lineCents[$item->getKey()];
                $stockBefore = (int) $product->stok;
                $stockAfter = $stockBefore - (int) $item->jumlah;

                DetailPesanan::create([
                    'id_pesanan' => $order->getKey(),
                    'id_produk' => $product->getKey(),
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => Money::fromCents($unitCents),
                    'subtotal' => Money::fromCents($subtotalCents),
                ]);

                $product->stok = $stockAfter;
                $product->save();

                RiwayatStok::create([
                    'id_produk' => $product->getKey(),
                    'jenis_perubahan' => 'keluar',
                    'jumlah_perubahan' => $item->jumlah,
                    'stok_sebelum' => $stockBefore,
                    'stok_sesudah' => $stockAfter,
                    'keterangan' => 'Checkout pesanan #'.$order->getKey(),
                    'tanggal_perubahan' => now(),
                ]);
            }

            $payment = Pembayaran::create([
                'id_pesanan' => $order->getKey(),
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'status_pembayaran' => 'belum_dibayar',
                'tanggal_pembayaran' => null,
                'kode_qris' => null,
                'midtrans_order_id' => $validated['metode_pembayaran'] === 'qris'
                    ? 'WS-'.$order->getKey().'-'.Str::upper(Str::random(10))
                    : null,
            ]);

            DetailKeranjang::where('id_keranjang', $cart->getKey())->delete();

            return $order->setRelation('pembayaran', $payment);
        });

        if ($order->pembayaran?->metode_pembayaran === 'qris') {
            try {
                $midtrans->createQrisTransaction($order->pembayaran);
            } catch (Exception $exception) {
                $isConflict = str_contains(strtolower($exception->getMessage()), '406')
                    || str_contains(strtolower($exception->getMessage()), 'conflict');

                if ($isConflict) {
                    try {
                        $payment = $order->pembayaran;
                        $payment->midtrans_order_id = 'WS-'.$order->getKey().'-'.Str::upper(Str::random(10));
                        $payment->midtrans_transaction_id = null;
                        $payment->qris_url = null;
                        $payment->save();
                        $midtrans->createQrisTransaction($payment);

                        return redirect()
                            ->route('pembeli.orders.show', $order)
                            ->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran melalui QRIS.');
                    } catch (Exception $retryException) {
                        report($retryException);
                    }
                } else {
                    report($exception);
                }

                return redirect()
                    ->route('pembeli.orders.show', $order)
                    ->withErrors(['pembayaran' => 'Pesanan sudah dibuat, tetapi QRIS belum berhasil disiapkan. Coba buat ulang QR dari detail pesanan.']);
            }

            return redirect()
                ->route('pembeli.orders.show', $order)
                ->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran melalui QRIS.');
        }

        return redirect()
            ->route('pembeli.orders.show', $order)
            ->with('status', 'Pesanan berhasil dibuat. Silakan bayar tunai saat mengambil pesanan di warung.');
    }
}
