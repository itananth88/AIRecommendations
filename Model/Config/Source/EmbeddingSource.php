<?php

namespace Anandan\AIRecommendations\Model\Config\Source;

class EmbeddingSource implements \Magento\Framework\Option\ArrayInterface
{
    /**
     * Options getter
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'openai', 'label' => __('OpenAI')],
            ['value' => 'ollama', 'label' => __('Ollama')]
        ];
    }
}