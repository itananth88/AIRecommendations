<?php
namespace Anandan\AIRecommendations\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputArgument;

class GenerateEmbeddings extends Command
{
    protected $state;
	
    public function __construct(
        State $state
    ) {
        $this->state = $state;
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName('ai:generate:embeddings')
            ->setDescription('Generate AI embeddings for all products via Ollama');
		$this->addArgument('type', InputArgument::OPTIONAL, __('Type code for execute'));
		parent::configure(); 
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    { 
        $this->state->setAreaCode('adminhtml');
			
        $output->writeln("<info>Starting AI embedding generation...</info>");
		
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
		$helper = $objectManager->get('Anandan\AIRecommendations\Helper\Data');
		
		$typeOfExecution = $input->getArgument('type');
		if($typeOfExecution == "cron"){
			$embedding = $helper->generateEmbeddingsByCron();
		}else{
			$embedding = $helper->generateEmbeddings();
		}
		
		$output->writeln($embedding);
        // $output->writeln("<info>✅ All embeddings generated successfully!</info>");
        return Cli::RETURN_SUCCESS;
    }
}
