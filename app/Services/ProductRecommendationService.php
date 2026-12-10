<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Support\Collection;

class ProductRecommendationService
{
    private const STOPWORDS = [
        'agar',
        'akan',
        'atau',
        'bahwa',
        'dalam',
        'dan',
        'dari',
        'dengan',
        'di',
        'ini',
        'itu',
        'ke',
        'lebih',
        'oleh',
        'pada',
        'sebagai',
        'untuk',
        'yang',
    ];

    /**
     * @return Collection<int, array{product: Produk, score: float}>
     */
    public function recommend(Collection $catalog, Collection $sources, int $limit = 4): Collection
    {
        $products = $catalog
            ->concat($sources)
            ->unique(fn (Produk $product): string => (string) $product->getKey())
            ->values();

        if ($products->count() < 2 || $sources->isEmpty() || $limit < 1) {
            return collect();
        }

        $sourceIds = $sources
            ->map(fn (Produk $product): string => (string) $product->getKey())
            ->unique()
            ->values();

        $documents = [];
        $documentFrequency = [];

        foreach ($products as $product) {
            $id = (string) $product->getKey();
            $terms = $this->terms($product);
            $documents[$id] = $terms;

            foreach (array_unique($terms) as $term) {
                $documentFrequency[$term] = ($documentFrequency[$term] ?? 0) + 1;
            }
        }

        $documentCount = count($documents);
        $vectors = [];

        foreach ($documents as $id => $terms) {
            if ($terms === []) {
                $vectors[$id] = [];
                continue;
            }

            $termCounts = array_count_values($terms);
            $vector = [];

            foreach ($termCounts as $term => $count) {
                $termFrequency = $count / count($terms);
                $inverseDocumentFrequency = log(($documentCount + 1) / (($documentFrequency[$term] ?? 0) + 1)) + 1;
                $vector[$term] = $termFrequency * $inverseDocumentFrequency;
            }

            $vectors[$id] = $vector;
        }

        $sourceVectors = $sourceIds
            ->filter(fn (string $id): bool => array_key_exists($id, $vectors))
            ->map(fn (string $id): array => $vectors[$id])
            ->all();

        if ($sourceVectors === []) {
            return collect();
        }

        $recommendations = [];

        foreach ($catalog as $product) {
            $id = (string) $product->getKey();

            if ($sourceIds->contains($id)) {
                continue;
            }

            $score = 0.0;

            foreach ($sourceVectors as $sourceVector) {
                $score += $this->cosineSimilarity($sourceVector, $vectors[$id] ?? []);
            }

            $score /= count($sourceVectors);

            if ($score > 0) {
                $recommendations[] = [
                    'product' => $product,
                    'score' => $score,
                ];
            }
        }

        usort($recommendations, static function (array $left, array $right): int {
            $scoreOrder = $right['score'] <=> $left['score'];

            return $scoreOrder !== 0
                ? $scoreOrder
                : ($left['product']->getKey() <=> $right['product']->getKey());
        });

        return collect(array_slice($recommendations, 0, $limit));
    }

    /**
     * @return array<int, string>
     */
    private function terms(Produk $product): array
    {
        $text = implode(' ', [
            $product->nama_produk ?? '',
            $product->kategori?->nama_kategori ?? '',
            $product->deskripsi ?? '',
        ]);
        $terms = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)) ?: [];

        return array_values(array_filter(
            $terms,
            static fn (string $term): bool => mb_strlen($term) > 1 && ! in_array($term, self::STOPWORDS, true),
        ));
    }

    /**
     * @param array<string, float> $left
     * @param array<string, float> $right
     */
    private function cosineSimilarity(array $left, array $right): float
    {
        if ($left === [] || $right === []) {
            return 0.0;
        }

        $dotProduct = 0.0;
        foreach ($left as $term => $weight) {
            $dotProduct += $weight * ($right[$term] ?? 0.0);
        }

        $leftNorm = sqrt(array_sum(array_map(static fn (float $weight): float => $weight ** 2, $left)));
        $rightNorm = sqrt(array_sum(array_map(static fn (float $weight): float => $weight ** 2, $right)));

        return $leftNorm === 0.0 || $rightNorm === 0.0
            ? 0.0
            : $dotProduct / ($leftNorm * $rightNorm);
    }
}
