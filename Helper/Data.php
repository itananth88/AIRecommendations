<?php
namespace Anandan\AIRecommendations\Helper;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Anandan\AIRecommendations\Model\EmbeddingGenerator;
use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class Data extends \Magento\Framework\App\Helper\AbstractHelper
{
    protected $collectionFactory;
    protected $recommendationGenerator;
	protected $resource;
	protected $logger;
	
    public function __construct(
		\Magento\Framework\App\Helper\Context $context,
        CollectionFactory $collectionFactory,
        EmbeddingGenerator $recommendationGenerator,
		ResourceConnection $resource,
		LoggerInterface $logger
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->recommendationGenerator = $recommendationGenerator;
		$this->resource = $resource->getConnection();
		$this->logger = $logger;
        parent::__construct($context);
    }
	
	
    /**
     * Get total product count from catalog
     */
    public function generateEmbeddingsByCron()
    {
		$this->resource->query("Insert Into cron_schedule SET job_code='generate_embedding_for_products', status='pending', scheduled_at=(now() + INTERVAL 2 MINUTE), created_at=now();");
		return "Cron schedule has been done.";
    }
	
     /**
     * Main entry point: orchestrates embedding generation
     */
    public function generateEmbeddings()
    {
		if(!$this->recommendationGenerator->getEmbeddingStatus()){
			return "Configuration should be enabled.";
		}
		$batchSize = 50;
        $totalCount = $this->getTotalProductCount();
        $totalPages = (int)ceil($totalCount / $batchSize);
		
        $this->logger->info("🔹 Total Products: {$totalCount} | Batches: {$totalPages}");
		
        for ($page = 1; $page <= $totalPages; $page++) {
            $products = $this->getProductBatch($page, $batchSize);
            $this->logger->info("Processing batch {$page}/{$totalPages} (size: " . count($products) . ")");
            $this->processBatch($products);
            gc_collect_cycles(); // memory cleanup after each batch
        }

        return "✅ Embedding generation completed successfully.";
    }

    /**
     * Get total product count from catalog
     */
    protected function getTotalProductCount(): int
    {
        return (int)$this->resource->fetchOne("SELECT COUNT(*) FROM catalog_product_entity");
    }

    /**
     * Fetch a product batch with essential attributes
     */
    protected function getProductBatch(int $page, int $limit): array
    {
        $collection = $this->collectionFactory->create()
            ->addAttributeToSelect([
                'name', 'sku', 'description',
                'meta_title', 'meta_keyword', 'meta_description', 'short_description'
            ])
            ->setPageSize($limit)
            ->setCurPage($page)
			->addAttributeToFilter('visibility', \Magento\Catalog\Model\Product\Visibility::VISIBILITY_BOTH)
			->addAttributeToFilter('status',\Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED);


        return $collection->getItems();
    }

    /**
     * Process a batch of products and generate embeddings
     */
    protected function processBatch(array $products): void
    {
        foreach ($products as $product) {
            try {
                $embedding = $this->recommendationGenerator->generateEmbedding($product);
                if ($embedding) {
					$message = "✅ Embedded: {$product->getSku()}";
                    $this->logger->info($message);
                } else {
					$message = "⚠️ No embedding for: {$product->getSku()}";
                    $this->logger->warning($message);
                }
				var_dump($message);
            } catch (\Throwable $e) {
				$errorMsg = "❌ Error for {$product->getSku()}: {$e->getMessage()}";
                $this->logger->error($errorMsg);
            }
        }
    }
}
