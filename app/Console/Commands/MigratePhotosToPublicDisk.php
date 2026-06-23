<?php

namespace App\Console\Commands;

use App\Models\Photo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigratePhotosToPublicDisk extends Command
{
    protected $signature   = 'photos:migrate-to-public {--dry-run : Tampilkan apa yang akan dipindah tanpa benar-benar memindah}';
    protected $description = 'Pindahkan foto lama dari local disk ke public disk';

    public function handle(): int
    {
        $photos  = Photo::all();
        $dryRun  = $this->option('dry-run');
        $moved   = 0;
        $missing = 0;
        $skipped = 0;

        if ($photos->isEmpty()) {
            $this->info('Tidak ada foto di database.');
            return 0;
        }

        $bar = $this->output->createProgressBar($photos->count());
        $bar->start();

        foreach ($photos as $photo) {
            $bar->advance();

            $localExists  = Storage::disk('local')->exists($photo->file_path);
            $publicExists = Storage::disk('public')->exists($photo->file_path);

            if ($publicExists) {
                $skipped++;
                continue;
            }

            if (!$localExists) {
                $this->newLine();
                $this->warn("  File tidak ditemukan di local: {$photo->file_path} (Photo ID: {$photo->id})");
                $missing++;
                continue;
            }

            if ($dryRun) {
                $this->newLine();
                $this->line("  [dry-run] Akan dipindah: {$photo->file_path}");
                $moved++;
                continue;
            }

            $content = Storage::disk('local')->get($photo->file_path);
            Storage::disk('public')->put($photo->file_path, $content);
            Storage::disk('local')->delete($photo->file_path);
            $moved++;
        }

        $bar->finish();
        $this->newLine(2);

        $label = $dryRun ? '[dry-run] Akan dipindah' : 'Dipindah';
        $this->info("{$label}    : {$moved}");
        $this->line("Sudah di public : {$skipped}");

        if ($missing > 0) {
            $this->warn("File hilang    : {$missing}");
        }

        return 0;
    }
}
