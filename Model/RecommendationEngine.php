<?php
namespace Anandan\AIRecommendations\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Catalog\Model\ProductRepository;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class RecommendationEngine
{
    protected $resource;
    protected $productRepository;
    protected $scopeConfig;

    public function __construct(
        ResourceConnection $resource,
        ProductRepository $productRepository,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->resource = $resource;
        $this->productRepository = $productRepository;
        $this->scopeConfig = $scopeConfig;
    }

    public function getRecommendedProducts($productId)
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('anandan_ai_embeddings');

        $main = $connection->fetchRow("SELECT * FROM $table WHERE product_id = ?", [$productId]);
        if (!$main) return [];

        $mainVec = json_decode($main['embedding'], true);
       
		$numProducts = (int)$this->scopeConfig->getValue(
			'ai_recommendations/general/num_products',
			ScopeInterface::SCOPE_STORE
		) ?: 5;

		$threshold = (float)$this->scopeConfig->getValue(
			'ai_recommendations/general/distance_threshold',
			ScopeInterface::SCOPE_STORE
		) ?: 0.25;


        $rows = $connection->fetchAll("SELECT * FROM $table WHERE product_id != ?", [$productId]);

        $similarities = [];
        foreach ($rows as $row) {
            $vec = json_decode($row['embedding'], true);
            $similarity = $this->cosineSimilarity($mainVec, $vec);
            if ($similarity >= (1 - $threshold)) {
                $similarities[$row['product_id']] = $similarity;
            }
        }

        arsort($similarities);
        $ids = array_slice(array_keys($similarities), 0, $numProducts);

        $products = [];
        foreach ($ids as $id) {
            try {
                $product = $this->productRepository->getById($id);
				if($product && $product->getStatus()){
					$products[] = $product;
				}
            } catch (\Exception $e) {}
        }
        return $products;
    }

    private function cosineSimilarity($a, $b)
	{
		if (empty($a) || empty($b) || count($a) != count($b)) {
			return 0;
		}

		$dot = $normA = $normB = 0;
		foreach ($a as $i => $v) {
			$dot += $v * $b[$i];
			$normA += $v * $v;
			$normB += $b[$i] * $b[$i];
		}

		// Avoid division by zero
		$denominator = sqrt($normA) * sqrt($normB);
		if ($denominator == 0) {
			return 0;
		}

		return $dot / $denominator;
	}
}
