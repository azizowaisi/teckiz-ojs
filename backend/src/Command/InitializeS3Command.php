<?php

namespace App\Command;

use App\Service\S3Service;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:init-s3',
    description: 'Initialize S3 bucket for file storage',
)]
class InitializeS3Command extends Command
{
    public function __construct(
        private S3Service $s3Service
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            // Test S3 connection
            $testPath = 'test/connection.txt';
            $this->s3Service->uploadFile($testPath, 'Connection test');
            
            if ($this->s3Service->fileExists($testPath)) {
                $this->s3Service->deleteFile($testPath);
                $io->success('S3 bucket initialized successfully!');
                return Command::SUCCESS;
            }
        } catch (\Exception $e) {
            $io->error('Failed to initialize S3: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

