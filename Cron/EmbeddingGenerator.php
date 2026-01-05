<?php
 
declare(strict_types=1);
 
namespace Anandan\AIRecommendations\Cron;

use RuntimeException;
 
class EmbeddingGenerator
{
    protected $_embeddingHelper;
 
    /**
    * Constructor
    *
    * @param Anandan\AIRecommendations\Helper\Data $embeddingHelper
    */
    public function __construct(\Anandan\AIRecommendations\Helper\Data $embeddingHelper)
    {
        $this->_embeddingHelper = $embeddingHelper;
    }
 
    /**
	* Execute the cron
	*
	* @return void
	*/
	public function execute()
	{
		$this->_embeddingHelper->generateEmbeddings();
	}
}