<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        [$startDate, $endDate] = $this->period($request);

        $orders = Pesanan::with(['detailPesanan', 'pembayaran'])
            ->whereBetween('tanggal_pesanan', [$startDate, $endDate])
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderByDesc('tanggal_pesanan')
            ->get();

        $detailRows = DetailPesanan::with(['produk.kategori', 'pesanan'])
            ->whereHas('pesanan', function ($query) use ($startDate, $endDate): void {
                $query->whereBetween('tanggal_pesanan', [$startDate, $endDate])
                    ->where('status_pesanan', '!=', 'dibatalkan');
            })
            ->get();

        $productSales = $detailRows
            ->groupBy('id_produk')
            ->map(function ($items): array {
                $product = $items->first()->produk;

                return [
                    'nama_produk' => $product?->nama_produk ?? 'Produk tidak tersedia',
                    'kategori' => $product?->kategori?->nama_kategori ?? 'Tanpa kategori',
                    'jumlah' => $items->sum('jumlah'),
                    'total' => $items->sum(fn ($item): float => (float) $item->subtotal),
                ];
            })
            ->sortByDesc('jumlah')
            ->take(10)
            ->values();

        $totalSales = (float) $orders->sum('total_harga');

        return view('pemilik.laporan.index', [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'orders' => $orders,
            'productSales' => $productSales,
            'totalSales' => $totalSales,
            'totalOrders' => $orders->count(),
            'totalItems' => $detailRows->sum('jumlah'),
            'paidOrders' => $orders->filter(fn ($order): bool => $order->pembayaran?->status_pembayaran === 'dibayar')->count(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        [$startDate, $endDate] = $this->period($request);

        $orders = Pesanan::with(['user', 'pembayaran', 'detailPesanan.produk'])
            ->whereBetween('tanggal_pesanan', [$startDate, $endDate])
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderByDesc('tanggal_pesanan')
            ->get();

        $filename = 'laporan-warungtri-'.$startDate->toDateString().'-'.$endDate->toDateString().'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'warungtri-');

        $rows = [[
            'Kode Pesanan',
            'Tanggal',
            'Pembeli',
            'Produk',
            'Metode Pembayaran',
            'Status Pembayaran',
            'Status Pesanan',
            'Total',
        ]];

        foreach ($orders as $order) {
            $rows[] = [
                'WT-'.$order->id_pesanan,
                (string) $order->tanggal_pesanan,
                $order->user?->nama ?? 'Tidak diketahui',
                $order->detailPesanan
                    ->map(fn (DetailPesanan $detail): string => $detail->produk?->nama_produk ?? 'Produk tidak tersedia')
                    ->implode(', '),
                $order->pembayaran?->metode_pembayaran ?? '-',
                $order->pembayaran?->status_pembayaran ?? '-',
                $order->status_pesanan,
                number_format((float) $order->total_harga, 2, '.', ''),
            ];
        }

        $this->createXlsx($path, $rows);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function createXlsx(string $path, array $rows): void
    {
        $sheetRows = [];

        foreach ($rows as $rowIndex => $row) {
            $cells = [];

            foreach ($row as $columnIndex => $value) {
                $column = chr(65 + $columnIndex);
                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells[] = '<c r="'.$column.($rowIndex + 1).'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
            }

            $sheetRows[] = '<row r="'.($rowIndex + 1).'">'.implode('', $cells).'</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."\n".'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            ."\n".'</worksheet>';

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Berkas XLSX tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."\n".'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            ."\n".'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            ."\n".'<Default Extension="xml" ContentType="application/xml"/>'
            ."\n".'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            ."\n".'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            ."\n".'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."\n".'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            ."\n".'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            ."\n".'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."\n".'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            ."\n".'<sheets><sheet name="Laporan Penjualan" sheetId="1" r:id="rId1"/></sheets>'
            ."\n".'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."\n".'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            ."\n".'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            ."\n".'</Relationships>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }

    private function period(Request $request): array
    {
        $validated = $request->validate([
            'mulai' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date', 'after_or_equal:mulai'],
        ], [
            'akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ]);

        $startDate = isset($validated['mulai'])
            ? Carbon::parse($validated['mulai'])->startOfDay()
            : now()->startOfMonth();
        $endDate = isset($validated['akhir'])
            ? Carbon::parse($validated['akhir'])->endOfDay()
            : now()->endOfDay();

        return [$startDate, $endDate];
    }
}
