<?php

namespace App\Services;

use App\Models\Photo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoService
{
    /**
     * Upload satu file dan simpan record ke tabel photos.
     *
     * @param  string        $modelType  FQCN model (misal: QcCheck::class)
     * @param  int           $modelId    ID record yang memiliki foto
     * @param  UploadedFile  $file       File yang diupload
     * @param  int           $uploadedBy ID user yang upload
     * @param  string|null   $label      Opsional — kelompok foto (misal: 'sender', 'receiver')
     */
    public function upload(string $modelType, int $modelId, UploadedFile $file, int $uploadedBy, string $label = null): Photo
    {
        $directory = $this->directory($modelType, $modelId);
        $fileName  = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path      = Storage::disk('public')->putFileAs($directory, $file, $fileName);

        return Photo::create([
            'model_type'  => $modelType,
            'model_id'    => $modelId,
            'label'       => $label,
            'file_name'   => $fileName,
            'file_path'   => $path,
            'mime_type'   => $file->getMimeType(),
            'file_size'   => $file->getSize(),
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * Hapus semua foto lama untuk model ini, lalu upload semua file baru.
     * Idempoten — aman dipanggil ulang untuk model yang sama.
     *
     * @param  string          $modelType
     * @param  int             $modelId
     * @param  UploadedFile[]  $files
     * @param  int             $uploadedBy
     */
    public function replaceAll(string $modelType, int $modelId, array $files, int $uploadedBy): void
    {
        $this->deleteAll($modelType, $modelId);

        foreach ($files as $file) {
            $this->upload($modelType, $modelId, $file, $uploadedBy);
        }
    }

    /**
     * Hapus semua foto (file + record DB) untuk model tertentu.
     */
    public function deleteAll(string $modelType, int $modelId): void
    {
        $photos = Photo::where('model_type', $modelType)
            ->where('model_id', $modelId)
            ->get();

        foreach ($photos as $photo) {
            Storage::disk('public')->delete($photo->file_path);
        }

        Photo::where('model_type', $modelType)
            ->where('model_id', $modelId)
            ->delete();
    }

    /**
     * Generate direktori penyimpanan berdasarkan model — misal: qc_check_photos/5
     */
    private function directory(string $modelType, int $modelId): string
    {
        $baseName = Str::snake(class_basename($modelType));

        return $baseName . '_photos/' . $modelId;
    }
}
