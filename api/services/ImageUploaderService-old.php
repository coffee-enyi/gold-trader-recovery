<?php
namespace App\Services;

use Phalcon\Di\Di;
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

    public function __construct()
    {
        $this->storageRoot = __DIR__ . '/../../storage/images';
        $this->publicPath  = '/uploads';

        // Check S3 config
        $env = $_ENV;
        $this->useS3 = (
            $env['IMAGE_STORAGE'] === 's3' ||
            ($env['AWS_S3_ENABLED'] ?? false)
        ) && class_exists(S3Client::class);

        if ($this->useS3) {
            try {
                $this->s3Client = new S3Client([
                    'version' => 'latest',
                    'region'  => $env['AWS_DEFAULT_REGION'],
                    'credentials' => [
                        'key'    => $env['AWS_ACCESS_KEY_ID'],
                        'secret' => $env['AWS_SECRET_ACCESS_KEY']
                    ]
                ]);
                $this->s3Bucket = $env['AWS_BUCKET'];
                $this->s3BucketUrl = rtrim($env['AWS_BUCKET_URL'] ?? '', '/');
            } catch (\Exception $e) {
                $this->useS3 = false;
                error_log('S3 init failed: ' . $e->getMessage());
            }
        }
    }

    public function uploadUserImages($files): array
    {
        $year  = date('Y');
        $month = date('m');
        $day   = date('d');

        // Get shard folder
        $shardPath = $this->getNextShardDir($year, $month, $day);
        $uploadid = $this->generateUploadId();
        $finalDir = "$shardPath/$uploadid";

        if (!is_dir($finalDir)) {
            mkdir($finalDir, 0755, true);
        }

        $urls = [];

        foreach ($files as $type => $file) {
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception("Upload error for $type");
            }

            $ext = $this->getSafeExtension($file['name']);
            $filename = "{$type}_{$uploadid}.{$ext}";
            //$key = "y{$year}/m{$month}/d{$day}/t{$this->extractShardNumber($shardPath).':'.05d}/{$uploadid}/{$filename}";
            $localPath = "$finalDir/$filename";

            $url = $this->uploadToStorage($file['tmp_name'], $key, $localPath);
            $urls[$type] = $url;
        }

        return $urls; // [ 'portrait' => '...', 'idFront' => '...' ]
    }

    private function uploadToStorage($tmpFile, $s3Key, $localPath): string
    {
        if ($this->useS3) {
            try {
                $result = $this->s3Client->putObject([
                    'Bucket' => $this->s3Bucket,
                    'Key' => $s3Key,
                    'SourceFile' => $tmpFile,
                    'ACL' => 'public-read',
                    'ContentType' => mime_content_type($tmpFile)
                ]);
                return $result['ObjectURL'] ?? "{$this->s3BucketUrl}/{$s3Key}";
            } catch (AwsException $e) {
                // Fallback to filesystem
                error_log('S3 upload failed: ' . $e->getMessage());
            }
        }

        // Fallback: save to filesystem
        $dir = dirname($localPath);
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        if (!copy($tmpFile, $localPath)) {
            throw new \Exception("Failed to save file locally");
        }

        return $this->publicPath . '/' . str_replace($this->storageRoot . '/', '', $localPath);
    }

    // --- Helpers ---

    private function getNextShardDir($year, $month, $day)
    {
        $base = "{$this->storageRoot}/y{$year}/m" . str_pad($month, 2, '0', STR_PAD_LEFT) . "/d" . str_pad($day, 2, '0', STR_PAD_LEFT)";
        if (!is_dir($base)) mkdir($base, 0755, true);

        $shards = glob("$base/t*");
        natsort($shards);

        foreach ($shards as $shard) {
            if (is_dir($shard) && $this->countSubfolders($shard) < 200) {
                return $shard;
            }
        }

        $nextNum = count($shards) + 1;
        $newShard = "$base/t" . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
        mkdir($newShard, 0755, true);
        return $newShard;
    }

    private function countSubfolders($dir) {
        $pattern = rtrim($dir, '/') . '/*';
        $items = glob($pattern, GLOB_ONLYDIR); // Only returns directories

        return $items ? count($items) : 0;
    }

    private function generateUploadId($length = 6) {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $l = strlen($chars) - 1;
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, $l)];
        }
        return $id;
    }

    private function getSafeExtension($filename) {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) ? $ext : 'jpeg';
    }

    private function extractShardNumber($path) {
        preg_match('/t(\d+)$/', $path, $matches);
        return (int)($matches[1] ?? 1);
    }
}