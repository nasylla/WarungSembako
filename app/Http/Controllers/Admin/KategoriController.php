<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,terpakai,kosong'],
        ]);

        $query = Kategori::withCount('produk')->orderBy('nama_kategori');

        if (! empty($validated['q'])) {
            $query->where('nama_kategori', 'like', '%'.$validated['q'].'%');
        }

        if (($validated['status'] ?? 'semua') === 'terpakai') {
            $query->having('produk_count', '>', 0);
        } elseif (($validated['status'] ?? 'semua') === 'kosong') {
            $query->having('produk_count', '=', 0);
        }

        return view('pemilik.kategori.index', [
            'categories' => $query->paginate(10)->withQueryString(),
            'search' => $validated['q'] ?? '',
            'statusFilter' => $validated['status'] ?? 'semua',
            'totalCategories' => Kategori::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                'regex:/\S/',
                Rule::unique('kategori', 'nama_kategori'),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.regex' => 'Nama kategori tidak boleh hanya berisi spasi.',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
        ]);

        Kategori::create($validated);

        return redirect()->route('pemilik.kategori.index')
            ->with('status', 'Kategori baru berhasil ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                'regex:/\S/',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategori->getKey(), 'id_kategori'),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.regex' => 'Nama kategori tidak boleh hanya berisi spasi.',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
        ]);

        $kategori->update($validated);

        return redirect()->route('pemilik.kategori.index')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->produk()->exists()) {
            return redirect()->route('pemilik.kategori.index')
                ->withErrors(['kategori' => 'Kategori tidak dapat dihapus karena masih memiliki produk.']);
        }

        $kategori->delete();

        return redirect()->route('pemilik.kategori.index')
            ->with('status', 'Kategori berhasil dihapus.');
    }
}
