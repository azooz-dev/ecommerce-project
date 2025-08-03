<?php

namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\Storage;

if (!function_exists('processImageSafely')) {
    /**
     * Safely process and save an uploaded image file
     * 
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $path
     * @param string $disk
     * @param int $maxWidth
     * @param int $quality
     * @return string|false
     */
    function processImageSafely($file, $path, $disk = 'public', $maxWidth = 800, $quality = 85)
    {
        try {
            // Generate unique filename
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            // Get the full storage path
            $storagePath = Storage::disk($disk)->path($path);
            
            // Ensure directory exists
            if (!is_dir($storagePath)) {
                mkdir($storagePath, 0755, true);
            }
            
            $fullPath = $storagePath . DIRECTORY_SEPARATOR . $fileName;
            
            // Get image info
            $imageInfo = getimagesize($file->getPathname());
            if (!$imageInfo) {
                throw new Exception('Invalid image file');
            }
            
            $mimeType = $imageInfo['mime'];
            $width = $imageInfo[0];
            $height = $imageInfo[1];
            
            // Create image resource based on type
            switch ($mimeType) {
                case 'image/jpeg':
                    $source = imagecreatefromjpeg($file->getPathname());
                    break;
                case 'image/png':
                    $source = imagecreatefrompng($file->getPathname());
                    break;
                case 'image/gif':
                    $source = imagecreatefromgif($file->getPathname());
                    break;
                default:
                    throw new Exception('Unsupported image type: ' . $mimeType);
            }
            
            if (!$source) {
                throw new Exception('Failed to create image resource');
            }
            
            // Calculate new dimensions if resizing is needed
            if ($width > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = intval(($height * $maxWidth) / $width);
                
                // Create new image
                $destination = imagecreatetruecolor($newWidth, $newHeight);
                
                // Preserve transparency for PNG and GIF
                if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
                    imagealphablending($destination, false);
                    imagesavealpha($destination, true);
                }
                
                // Resize
                imagecopyresampled($destination, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($source);
                $source = $destination;
            }
            
            // Save based on original type
            $success = false;
            switch ($mimeType) {
                case 'image/jpeg':
                    $success = imagejpeg($source, $fullPath, $quality);
                    break;
                case 'image/png':
                    $success = imagepng($source, $fullPath, 9);
                    break;
                case 'image/gif':
                    $success = imagegif($source, $fullPath);
                    break;
            }
            
            // Clean up
            imagedestroy($source);
            
            if (!$success) {
                throw new Exception('Failed to save processed image');
            }
            
            return $fileName;
            
        } catch (Exception $e) {
            // Log error and fall back to simple upload
            error_log('Image processing failed: ' . $e->getMessage());
            
            // Use the existing uploadFile function as fallback
            return uploadFile($file, $path, $disk);
        }
    }
}

if (!function_exists('getImagePath')) {
    /**
     * Get properly formatted image path
     * 
     * @param string $imageName
     * @param string $directory
     * @return string
     */
    function getImagePath($imageName, $directory = 'category_images')
    {
        if (!$imageName) {
            return '';
        }
        
        // Ensure proper path formatting
        $path = storage_path('app/public/' . $directory . '/' . $imageName);
        
        // Normalize path separators
        return str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
    }
}