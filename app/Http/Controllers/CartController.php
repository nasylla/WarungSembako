<?php

namespace App\Http\Controllers;

use App\Models\DetailKeranjang;
use App\Models\Keranjang;
use App\Models\Produk;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = Keranjang::with('detailKeranjang.produk.kategori')
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->first();

        return view('pembeli.cart.index', ['cart' => $cart]);
    }

    public function add(Request $request, Produk $produk): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'next_step' => ['nullable', Rule::in(['cart', 'checkout', 'stay'])],
        ]);
        $userId = (int) $request->user()->getAuthIdentifier();

        DB::transaction(function () use ($validated, $userId, $produk): void {
            $cart = $this->lockedCart($userId);
            $product = Produk::whereKey($produk->getKey())->lockForUpdate()->firstOrFail();
            $detail = DetailKeranjang::where('id_keranjang', $cart->getKey())
                ->where('id_produk', $product->getKey())
                ->lockForUpdate()
                ->first();
            $quantity = (int) $validated['jumlah'] + (int) ($detail?->jumlah ?? 0);

            $this->ensureStock($product, $quantity);

            $detail ??= new DetailKeranjang([
                'id_keranjang' => $cart->getKey(),
                'id_produk' => $product->getKey(),
            ]);
            $detail->jumlah = $quantity;
            $detail->subtotal = Money::fromCents(Money::toCents($product->harga) * $quantity);
            $detail->save();
        });

        if ($request->expectsJson()) {
            $cart = Keranjang::with('detailKeranjang')
                ->where('id_users', $userId)
                ->firstOrFail();

            return response()->json([
                'message' => 'Produk berhasil ditambahkan ke keranjang.',
                'cart_item_count' => (int) $cart->detailKeranjang->sum('jumlah'),
            ]);
        }

        if (($validated['next_step'] ?? 'cart') === 'stay') {
            return redirect()
                ->route('pembeli.products.show', $produk)
                ->with('status', 'Produk berhasil ditambahkan ke keranjang.');
        }

        $destination = ($validated['next_step'] ?? 'cart') === 'checkout'
            ? 'pembeli.checkout'
            : 'pembeli.cart';

        return redirect()->route($destination)->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $detailKeranjang): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'return_to' => ['nullable', Rule::in(['cart', 'checkout'])],
        ]);
        $userId = (int) $request->user()->getAuthIdentifier();

        DB::transaction(function () use ($validated, $userId, $detailKeranjang): void {
            $cart = $this->lockedCart($userId);
            $detail = DetailKeranjang::where('id_keranjang', $cart->getKey())
                ->whereKey($detailKeranjang)
                ->lockForUpdate()
                ->firstOrFail();
            $product = Produk::whereKey($detail->id_produk)->lockForUpdate()->firstOrFail();
            $quantity = (int) $validated['jumlah'];

            $this->ensureStock($product, $quantity);

            $detail->jumlah = $quantity;
            $detail->subtotal = Money::fromCents(Money::toCents($product->harga) * $quantity);
            $detail->save();
        });

        $destination = ($validated['return_to'] ?? 'cart') === 'checkout'
            ? 'pembeli.checkout'
            : 'pembeli.cart';

        return redirect()->route($destination)->with('status', 'Jumlah produk di keranjang diperbarui.');
    }

    public function remove(Request $request, int $detailKeranjang): RedirectResponse
    {
        $validated = $request->validate([
            'return_to' => ['nullable', Rule::in(['cart', 'checkout'])],
        ]);
        $cart = Keranjang::where('id_users', $request->user()->getAuthIdentifier())->firstOrFail();
        $deleted = DetailKeranjang::where('id_keranjang', $cart->getKey())
            ->whereKey($detailKeranjang)
            ->delete();

        if ($deleted === 0) {
            throw (new ModelNotFoundException)->setModel(DetailKeranjang::class, [$detailKeranjang]);
        }

        $destination = ($validated['return_to'] ?? 'cart') === 'checkout'
            ? 'pembeli.checkout'
            : 'pembeli.cart';

        return redirect()->route($destination)->with('status', 'Produk dihapus dari keranjang.');
    }

    private function lockedCart(int $userId): Keranjang
    {
        $cart = Keranjang::firstOrCreate(
            ['id_users' => $userId],
            ['tanggal_dibuat' => now()],
        );

        return Keranjang::whereKey($cart->getKey())->lockForUpdate()->firstOrFail();
    }

    private function ensureStock(Produk $product, int $quantity): void
    {
        if ($product->stok < $quantity) {
            throw ValidationException::withMessages([
                'jumlah' => $product->stok > 0
                    ? "Stok tidak mencukupi. Tersedia {$product->stok}."
                    : 'Produk sedang habis dan tidak dapat ditambahkan.',
            ]);
        }
    }
}
