<?php
namespace Anandan\AIRecommendations\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class EmbeddingGenerator
{
	
    /**
     * System configuration paths
     */
    const XML_PATH_AIRECO_ENABLE = 'ai_recommendations/general/enabled';
    const XML_PATH_AIRECO_APIKEY  = 'ai_recommendations/general/api_key';
    const XML_PATH_EMBEDDING_SOURCE  = 'ai_recommendations/general/embedding_source';
	
    protected $resource;
    protected $scopeConfig;

    /**
     * @var EncryptorInterface
     */
    protected $encryptor;
	
    public function __construct(
        ResourceConnection $resource,
        ScopeConfigInterface $scopeConfig,
		EncryptorInterface $encryptor
    ) {
        $this->resource = $resource;
        $this->scopeConfig = $scopeConfig;
		$this->encryptor      = $encryptor;
    }

    public function getEmbeddingStatus()
	{
		return $this->scopeConfig->getValue(self::XML_PATH_AIRECO_ENABLE);
	}
		
    public function generateEmbedding(ProductInterface $product)
    {
		try{
			$source = $this->scopeConfig->getValue(self::XML_PATH_EMBEDDING_SOURCE);

			$text = implode(' ', [
				$product->getName(),
				$product->getSku(),
				$product->getMetaTitle(),
				$product->getMetaKeyword(),
				$product->getMetaDescription(),
				strip_tags($product->getDescription()),
				strip_tags($product->getShortDescription())
			]);

			// Call embedding API (example: OpenAI)
			if($source == "openai"){
				$embedding = $this->generateEmbeddingFromOpenAi($text);
			}else if($source == "ollama"){
				$embedding = $this->generateEmbeddingFromOllama($text);
			}else{
				return false;
			}

			$connection = $this->resource->getConnection();
			$table = $this->resource->getTableName('anandan_ai_embeddings');

			$connection->insertOnDuplicate($table, [
				'product_id' => $product->getId(),
				'embedding' => json_encode($embedding)
			]);
			return true;
		} catch (\Exception $e) {
			// Optional: log the error
			// error_log('Ollama embedding error: ' . $e->getMessage());
			return false;
		}
    }

    private function generateEmbeddingFromOpenAi($text)
    {
		$apiKey = $this->encryptor->decrypt($this->scopeConfig->getValue(self::XML_PATH_AIRECO_APIKEY));
        if (!$apiKey) return;
		
        $ch = curl_init('https://api.openai.com/v1/embeddings');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $apiKey",
                "Content-Type: application/json"
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'model' => 'text-embedding-3-small',
                'input' => $text
            ])
        ]);

        $response = json_decode(curl_exec($ch), true);
		//var_dump($response);exit;
        curl_close($ch);
        return $response['data'][0]['embedding'] ?? [];
    }

	
	private function generateEmbeddingFromOllama($text)
	{
		try {
			$client = new \GuzzleHttp\Client(['timeout' => 30]);
			
			$response = $client->post('http://127.0.0.1:11434/api/embeddings', [
				'headers' => [
					'Content-Type' => 'application/json',
				],
				'json' => [
					'model' => 'nomic-embed-text',
					'prompt' => $text
				]
			]);

			$data = json_decode($response->getBody(), true);
			//var_dump($data);exit; 
			if (isset($data['embedding']) && is_array($data['embedding']) && count($data['embedding']) > 0) {
				return $data['embedding'];
			}

			// If Ollama returns empty array
			return null;
		} catch (\Exception $e) {
			// Optional: log the error
			// error_log('Ollama embedding error: ' . $e->getMessage());
			return null;
		}
	}
}
