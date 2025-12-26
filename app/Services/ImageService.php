<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    public function upload($file, $folder)
    {
        if (!$file) {
            throw new \Exception('No file uploaded.');
        }

        if (!Storage::disk('public')->exists($folder)) {
            Storage::disk('public')->makeDirectory($folder);
        }
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs($folder, $filename, 's3');
        Storage::disk('s3')->setVisibility($path, 'public');


        return [
            'path' => $path,
            'url' => Storage::disk('s3')->url($path)
        ];
    }

    public function delete($fileUrl)
    {
        if (!$fileUrl) return;

        $parsedUrl = parse_url($fileUrl);
        $key = ltrim($parsedUrl['path'], '/');

         if (Storage::disk('s3')->exists($key)) {
            Storage::disk('s3')->delete($key);
        }
        // if(!$path)
        // {
        //     return;
        // }
        // $path=str_replace('/storage/','',$path);
        //  if (!Storage::disk('public')->exists($path)) {
        //     Storage::disk('public')->delete($path);
        // }
    }
    public function uploadS3($file, $folder)
    {
        if (!$file) {
            throw new \Exception('No file provided');
        }

        $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($folder, $filename, 's3');

        Storage::disk('s3')->setVisibility($path, 'public');

        return [
            'path' => $path,
            // 'url'  => Storage::disk('s3')->url($path),
        ];
    }

    public function deleteS3($fileUrl)
    {
        if (!$fileUrl) return;

        $key = ltrim(parse_url($fileUrl, PHP_URL_PATH), '/');

        if (Storage::disk('s3')->exists($key)) {
            Storage::disk('s3')->delete($key);
        }
    }
     public function uploadBase64(string $base64, string $folder)
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
            throw new \Exception('Invalid base64 image');
        }

        $extension = $type[1]; // png, jpg, webp etc
        $imageData = base64_decode(substr($base64, strpos($base64, ',') + 1));

        $filename = Str::uuid() . '.' . $extension;
        $path = $folder . '/' . $filename;

        Storage::disk('public')->put($path, $imageData);

        return [
            'path' => $path,
            'url'  => asset('storage/' . $path)
        ];
    }

    // Delete base64 image (local)
    public function deleteBase64(string $path)
    {
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

}

