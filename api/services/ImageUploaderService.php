<?php

namespace Services;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

class ImageUploaderService
{
    private $storageRoot;
    private $publicPath;
    private $s3Client;
    private $s3Bucket;
    private $s3BucketUrl;
    private $useS3 = false;

    // Configurable limits
    private int $maxFileSize; 
    private $allowedMimeTypes = [
        'image/jpeg', 'image/jpg',
        'image/png',
        'image/webp'
    ];
    private $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct()
    {
        $env = $_ENV;
        $this->storageRoot = rtrim(__DIR__ . '/../storage/images', '/');
        //$this->storageRoot = rtrim('/storage/images', '/');//var_dump($this->storageRoot);exit;
        $this->publicPath  = $env['APP_URL'] . '/images'; // e.g., https://yoursite.com/uploads/...
        $this->maxFileSize = ((int)($env['MAX_IMAGE_UPLOAD_MB'] ?? 1)) * 1024 * 1024;

        // Check if S3 should be used
        $s3Enabled = ($env['AWS_S3_ENABLED'] ?? 'false') === 'true';
        $hasCredentials = !empty($env['AWS_ACCESS_KEY_ID']) && !empty($env['AWS_SECRET_ACCESS_KEY']);

        $this->useS3 = $s3Enabled && $hasCredentials && class_exists(S3Client::class);

        if ($this->useS3) {
            try {
                $this->s3Client = new S3Client([
                    'version' => 'latest',
                    'region'  => $env['AWS_DEFAULT_REGION'] ?? 'us-east-1',
                    'credentials' => [
                        'key'    => $env['AWS_ACCESS_KEY_ID'],
                        'secret' => $env['AWS_SECRET_ACCESS_KEY']
                    ]
                ]);
                $this->s3Bucket = $env['AWS_BUCKET'];
                $this->s3BucketUrl = rtrim($env['AWS_BUCKET_URL'] ?? '', '/');
            } catch (\Exception $e) {
                $this->useS3 = false;
                error_log('S3 Client init failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Upload user images (portrait, idFront, idBack)
     * @param array $files [ 'portrait' => $_FILES['portrait'], ... ]
     * @return array [ 'portrait' => 'url', 'idFront' => 'url', 'idBack' => 'url' ]
     * @throws \Exception on failure
     */
    public function uploadUserImages($files): array
    {
        $year  = date('Y');
        $month = date('m');
        $day   = date('d');

        // Get or create shard folder (t00001, t00002, ...)
        $shardPath = $this->getNextShardDir($year, $month, $day);
        $shardNum  = $this->extractShardNumber($shardPath);
        $uploadid  = $this->generateUploadId();

        $urls = [];

        foreach ($files as $type => $file) {
            if (!$file || !isset($file['tmp_name']) || !isset($file['name'])) {
                throw new \Exception("Missing file data for {$type}");
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception("Upload error (code {$file['error']}) for {$type}");
            }

            // Validate file
            $this->validateUpload($file);

            $ext = $this->getSafeExtension($file['name']);
            $filename = "{$type}_{$uploadid}.{$ext}";

            // Generate key/path
            $key = sprintf(
                'y%s/m%s/d%s/t%03d/%s/%s',
                $year,
                $month,
                $day,
                $shardNum,
                $uploadid,
                $filename
            );

            $localPath = "{$this->storageRoot}/{$key}";

            // Upload (S3 → fallback to FS)
            $url = $this->uploadToStorage($file['tmp_name'], $key, $localPath);

            $urls[$type] = $url;
        }

        return $urls;
    }

    // ====================
    // Upload & Storage
    // ====================

    private function uploadToStorage($tmpFile, $key, $localPath): string
    {
        if ($this->useS3) {
            try {
                $result = $this->s3Client->putObject([
                    'Bucket' => $this->s3Bucket,
                    'Key'    => $key,
                    'SourceFile' => $tmpFile,
                    'ACL'    => 'public-read',
                    'ContentType' => mime_content_type($tmpFile)
                ]);

                return $result['ObjectURL'] ?? "{$this->s3BucketUrl}/{$key}";
            } catch (AwsException $e) {
                error_log("S3 upload failed for {$key}: " . $e->getMessage());
                // Continue to fallback
            }
        }

        // Fallback: save to filesystem
        $dir = dirname($localPath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new \Exception("Failed to create directory: {$dir}");
            }
        }

        if (!copy($tmpFile, $localPath)) {
            throw new \Exception("Failed to save file: {$localPath}");
        }

        // Return relative URL
        return $this->publicPath . '/' . ltrim(str_replace($this->storageRoot, '', $localPath), '/');
    }

    // ====================
    // Validation
    // ====================

    private function validateUpload($file)
    {
        if ($file['size'] === 0) {
            throw new \Exception('File is empty');
        }

        if ($file['size'] > $this->maxFileSize) {
            throw new \Exception('File too large. Maximum ' . $_ENV['MAX_IMAGE_UPLOAD_MB'] . 'MB allowed.');
        }

        $mimeType = mime_content_type($file['tmp_name']);
        if (!in_array($mimeType, $this->allowedMimeTypes)) {
            throw new \Exception('Invalid file type. Only JPG, PNG, WEBP allowed.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions)) {
            throw new \Exception('File extension not allowed.');
        }
    }

    private function getSafeExtension($filename)
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, $this->allowedExtensions) ? $ext : 'jpeg';
    }

    // ====================
    // Path & Folder Logic
    // ====================

    private function getNextShardDir($year, $month, $day)
    {
        $base = "{$this->storageRoot}/y{$year}/m" . str_pad($month, 2, '0', STR_PAD_LEFT) . "/d" . str_pad($day, 2, '0', STR_PAD_LEFT);
        
        if (!is_dir($base)) {
            if (!mkdir($base, 0755, true)) {
                throw new \Exception("Failed to create base directory: {$base}");
            }
        }

        $shards = glob("$base/t*");
        natsort($shards);

        foreach ($shards as $shard) {
            if (is_dir($shard) && $this->countSubfolders($shard) < 10000) {
                return $shard;
            }
        }

        $nextNum = count($shards) + 1;
        $newShard = "$base/t" . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        
        if (!mkdir($newShard, 0755, true)) {
            throw new \Exception("Failed to create shard directory: {$newShard}");
        }

        return $newShard;
    }

    private function countSubfolders($dir)
    {
        $pattern = rtrim($dir, '/') . '/*';
        $dirs = glob($pattern, GLOB_ONLYDIR);
        return $dirs ? count($dirs) : 0;
    }

    private function extractShardNumber($path)
    {
        preg_match('/t(\d+)$/', $path, $matches);
        return (int)($matches[1] ?? 1);
    }

    private function generateUploadId($length = 8)
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Base32-safe, no 0/O/1/I
        $l = strlen($chars) - 1;
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, $l)];
        }
        return $id;
    }
}