<?php

namespace App\Helpers;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Http\UploadedFile;

class Upload
{
    public UploadedFile $file;
    public string $path;
    public string $disk;
    public bool $afterCommit;

    // uploaded
    public string $extension;
    public string $key;
    public string $url;
    public string $name;

    public function __construct($file, string $path, bool $afterCommit = true, $disk = 'public')
    {
        $this->file = $file;
        $this->path = $path;
        $this->afterCommit = $afterCommit;
        $this->disk = $disk;

        $this->prepareUpload();

        if ($afterCommit && DB::transactionLevel() > 0) {
            DB::afterCommit(function () {
                $this->commit();
            });

            return;
        }

        $this->commit();
    }

    public function prepareUpload()
    {
        $key = Str::uuid();

        $name = $this->file->getClientOriginalName();
        $extension = $this->file->getClientOriginalExtension();

        $this->extension = $extension;
        $this->key = $key;
        $this->name = "{$this->key}-{$name}";
        $this->url = $this->path . '/' . $this->name;

        return $this;
    }

    public function commit()
    {
        if ($this->file instanceof UploadedFile) {
            $this->file->storeAs($this->path, $this->name, [
                'disk' => $this->disk,
            ]);

            return $this;
        }

        Storage::disk($this->disk)->putFileAs($this->path, $this->file, $this->name);

        return $this;
    }
}

class FileUpload
{
    public static function upload($file, string $path, bool $afterCommit = true, string $disk = 'public', string $driver = 'local', bool $compress = true, int $quality = 80, int $maxWidth = 1200)
    {
        // If compression is requested and this is an image file
        if ($compress && is_file($file) && self::isImage($file)) {
            $file = self::compressImage($file, $quality, $maxWidth);
        }

        return new Upload(
            file: $file,
            path: $path,
            afterCommit: $afterCommit,
            disk: $disk,
        );
    }

    public static function uploadMany(array $files, string $path, bool $afterCommit = true, string $disk = 'public', string $driver = 'local', bool $compress = true, int $quality = 80, int $maxWidth = 1200)
    {
        return Arr::map($files, function ($file) use ($path, $afterCommit, $disk, $driver, $compress, $quality, $maxWidth) {
            // If compression is requested and this is an image file
            if ($compress && is_file($file) && self::isImage($file)) {
                $file = self::compressImage($file, $quality, $maxWidth);
            }

            return new Upload(
                file: $file,
                path: $path,
                afterCommit: $afterCommit,
                disk: $disk,
            );
        });
    }

    public static function delete(string $path, string $disk = 'public')
    {
        $result = Storage::disk($disk)->delete($path);

        if (!$result) {
            return false;
        }

        return true;
    }

    /**
     * Compress an image file
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param int $quality
     * @param int $maxWidth
     * @return \Illuminate\Http\UploadedFile
     */
    private static function compressImage($file, int $quality = 80, int $maxWidth = 1200)
    {
        // Only compress if file size is above 512KB
        if ($file->getSize() <= 512000) {
            return $file;
        }

        // Create an instance of the image
        $manager = new ImageManager(new Driver);
        $img = $manager->read($file->getRealPath());

        // Resize (maintaining aspect ratio)
        $img->scale(width: $maxWidth);

        // Compress the image
        $extension = $file->getClientOriginalExtension();
        if (in_array(strtolower($extension), ['jpg', 'jpeg'])) {
            $compressed = $img->toJpeg(quality: $quality);
        } elseif (strtolower($extension) === 'png') {
            $compressed = $img->toPng(compression: 9); // PNG uses different compression scale (0-9)
        } elseif (strtolower($extension) === 'webp') {
            $compressed = $img->toWebp(quality: $quality);
        } else {
            // For other formats, return the original file
            return $file;
        }

        // Create temp file with the compressed image
        $tempPath = tempnam(sys_get_temp_dir(), 'img_');
        file_put_contents($tempPath, $compressed);

        // Create new UploadedFile from the compressed image
        $newFile = new UploadedFile(
            $tempPath,
            $file->getClientOriginalName(),
            $file->getClientMimeType(),
            null,
            true // This is important to mark it as tested and valid
        );

        // Register a shutdown function to delete the temp file after script execution
        // This ensures the file remains available while needed but is cleaned up afterward
        register_shutdown_function(function () use ($tempPath) {
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }
        });

        return $newFile;
    }

    /**
     * Check if a file is an image
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @return bool
     */
    private static function isImage($file)
    {
        $mimeType = $file->getMimeType();
        return strpos($mimeType, 'image/') === 0;
    }
}
