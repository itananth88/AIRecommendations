<?php
namespace Anandan\AIRecommendations\Block;

use Magento\Framework\View\Element\Template;
use Anandan\AIRecommendations\Model\RecommendationEngine;
use Magento\Framework\Registry;

class Recommendations extends Template
{
    protected $engine;
    protected $registry;

    public function __construct(
        Template\Context $context,
        RecommendationEngine $engine,
        Registry $registry,
        array $data = []
    ) {
        $this->engine = $engine;
        $this->registry = $registry;
        parent::__construct($context, $data);
    }

    public function getRecommendedProducts()
    {
        $product = $this->registry->registry('current_product');
        if (!$product) return [];
        return $this->engine->getRecommendedProducts($product->getId());
    }
}
