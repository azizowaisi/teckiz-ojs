<?php

namespace App\Service;

use Aws\S3\S3Client;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class S3Service
{
    private S3Client $s3Client;
    private Filesystem $filesystem;
    private string $bucket;

    public function __construct(
        ParameterBagInterface $params,
        string $awsEndpoint = null,
        string $awsAccessKeyId = null,
        string $awsSecretAccessKey = null,
        string $awsRegion = null,
        string $awsBucket = null
    ) {
        $config = [
            'version' => 'latest',
            'region' => $awsRegion ?? $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
        ];

        if ($awsEndpoint) {
            $config['endpoint'] = $awsEndpoint;
            $config['use_path_style_endpoint'] = true;
        }

        if ($awsAccessKeyId && $awsSecretAccessKey) {
            $config['credentials'] = [
                'key' => $awsAccessKeyId,
                'secret' => $awsSecretAccessKey,
            ];
        }

        $this->s3Client = new S3Client($config);
        $this->bucket = $awsBucket ?? $_ENV['AWS_BUCKET'] ?? 'teckiz-ojs-files';

        $adapter = new AwsS3V3Adapter($this->s3Client, $this->bucket);
        $this->filesystem = new Filesystem($adapter);

        $this->ensureBucketExists();
    }

    private function ensureBucketExists(): void
    {
        if (!$this->s3Client->doesBucketExist($this->bucket)) {
            $this->s3Client->createBucket(['Bucket' => $this->bucket]);
        }
    }

    public function uploadFile(string $path, string $content, string $mimeType = null): bool
    {
        $config = [];
        if ($mimeType) {
            $config['ContentType'] = $mimeType;
        }

        return $this->filesystem->write($path, $content, $config);
    }

    public function uploadFileFromStream(string $path, $stream, string $mimeType = null): bool
    {
        $config = [];
        if ($mimeType) {
            $config['ContentType'] = $mimeType;
        }

        return $this->filesystem->writeStream($path, $stream, $config);
    }

    public function downloadFile(string $path): string
    {
        return $this->filesystem->read($path);
    }

    public function downloadFileStream(string $path)
    {
        return $this->filesystem->readStream($path);
    }

    public function deleteFile(string $path): bool
    {
        return $this->filesystem->delete($path);
    }

    public function fileExists(string $path): bool
    {
        return $this->filesystem->fileExists($path);
    }

    public function getFileUrl(string $path, int $expiration = 3600): string
    {
        $command = $this->s3Client->getCommand('GetObject', [
            'Bucket' => $this->bucket,
            'Key' => $path,
        ]);

        $request = $this->s3Client->createPresignedRequest($command, '+' . $expiration . ' seconds');
        return (string) $request->getUri();
    }

    public function generatePath(string $companyId, ?string $journalId = null, ?string $submissionId = null, ?string $reviewId = null, string $filename = ''): string
    {
        $path = "company/{$companyId}";
        
        if ($journalId) {
            $path .= "/journal/{$journalId}";
        }
        
        if ($submissionId) {
            $path .= "/submission/{$submissionId}";
        }
        
        if ($reviewId) {
            $path .= "/review/{$reviewId}";
        }
        
        if ($filename) {
            $path .= "/files/{$filename}";
        }
        
        return $path;
    }

    public function getFilesystem(): Filesystem
    {
        return $this->filesystem;
    }
}

