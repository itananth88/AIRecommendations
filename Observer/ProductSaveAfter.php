<?php
namespace Anandan\AIRecommendations\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Anandan\AIRecommendations\Model\EmbeddingGenerator;

class ProductSaveAfter implements ObserverInterface
{
    protected $generator;

    public function __construct(EmbeddingGenerator $generator)
    {
        $this->generator = $generator;
    }

    public function execute(Observer $observer)
    {
        $product = $observer->getProduct();
        if ($product && $product->getId()) {
            $this->generator->generateEmbedding($product);
        }
    }
}
