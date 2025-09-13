<?php
namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FileHelper
{
   public static function getDefaultUserImage()
   {
      return asset('global_assets/images/user.png');
   }
   /**
    * Handle file upload with support for multiple storage disks
    */
   public static function uploadFile(
      UploadedFile $file,
      string $folder = 'uploads',
      string $disk = 'public',
      ?string $filename = null
   ): ?string {
      try {
         // Generate filename if not provided
         $filename = $filename ?: self::generateFilename($file);

         // Store the file
         $path = $file->storeAs($folder, $filename, $disk);

         // Return the appropriate URL based on disk
         return self::getFileUrl($path, $disk);

      } catch (\Exception $e) {
         Log::error("File upload failed: " . $e->getMessage());
         return null;
      }
   }

   /**
    * Generate a unique filename
    */
   public static function generateFilename(UploadedFile $file): string
   {
      $extension = $file->getClientOriginalExtension();
      return uniqid() . '_' . time() . '.' . $extension;
   }

   /**
    * Get the public URL for a stored file (FIXED)
    */
   public static function getFileUrl(string $path, string $disk = 'public'): string
   {
      // For local and public disks, use the asset helper
      if (in_array($disk, ['local', 'public'])) {
         if ($disk === 'public') {
            return asset('storage/' . $path);
         }
         return Storage::disk($disk)->url($path); // For local disk
      }

      // For S3 and other cloud disks
      if ($disk === 's3') {
         return Storage::disk('s3')->url($path);
      }

      // Fallback for other disks
      return Storage::disk($disk)->url($path);
   }

   /**
    * Alternative: Simple URL generator that works with all disks
    */
   public static function getSimpleFileUrl(string $path, string $disk = 'public'): string
   {
      try {
         // For S3 and cloud disks
         if ($disk === 's3' || config("filesystems.disks.{$disk}.driver") === 's3') {
            return Storage::disk($disk)->url($path);
         }

         // For local public disk
         if ($disk === 'public') {
            return asset('storage/' . $path);
         }

         // For local disk and others
         return Storage::disk($disk)->url($path);

      } catch (\Exception $e) {
         Log::warning("URL generation failed for disk {$disk}: " . $e->getMessage());
         return $path; // Return path as fallback
      }
   }

   /**
    * Get file metadata
    */
   public static function getFileMetadata(UploadedFile $file): array
   {
      return [
         'original_name' => $file->getClientOriginalName(),
         'extension' => $file->getClientOriginalExtension(),
         'mime_type' => $file->getClientMimeType(),
         'size' => $file->getSize(),
         'size_human' => self::bytesToHuman($file->getSize()),
         'error' => $file->getError(),
         'is_valid' => $file->isValid(),
      ];
   }

   /**
    * Convert bytes to human readable format
    */
   public static function bytesToHuman(int $bytes, int $precision = 2): string
   {
      $units = ['B', 'KB', 'MB', 'GB', 'TB'];

      for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
         $bytes /= 1024;
      }

      return round($bytes, $precision) . ' ' . $units[$i];
   }

   /**
    * Delete a file from storage
    */
   public static function deleteFile(string $path, string $disk = 'public'): bool
   {
      try {
         return Storage::disk($disk)->delete($path);
      } catch (\Exception $e) {
         Log::error("File deletion failed: " . $e->getMessage());
         return false;
      }
   }

}