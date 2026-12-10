<?php

namespace Tests\Unit;

use App\Models\Kategori;
use App\Models\Produk;
use App\Services\ProductRecommendationService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class ProductRecommendationServiceTest extends TestCase
{
    public function test_it_ranks_products_by_shared_name_category_and_description_terms(): void
    {
        $source = $this->product(1, 'Teh Hijau', 'Daun teh untuk minuman hangat.', 'Minuman');
        $similar = $this->product(2, 'Teh Melati', 'Minuman teh dengan aroma melati.', 'Minuman');
        $unrelated = $this->product(3, 'Sabun Mandi', 'Sabun untuk membersihkan badan.', 'Kebutuhan Rumah');

        $recommendations = (new ProductRecommendationService)->recommend(
            new Collection([$similar, $unrelated]),
            new Collection([$source]),
            4,
        );

        $this->assertSame([$similar->getKey()], $recommendations->pluck('product.id_produk')->all());
        $this->assertGreaterThan(0, $recommendations->first()['score']);
    }

    private function product(int $id, string $name, string $description, string $categoryName): Produk
    {
        $product = new Produk([
            'nama_produk' => $name,
            'deskripsi' => $description,
        ]);
        $product->setAttribute('id_produk', $id);
        $product->setRelation('kategori', new Kategori(['nama_kategori' => $categoryName]));

        return $product;
    }
}
