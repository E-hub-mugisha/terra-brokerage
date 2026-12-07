<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * One-time move of files uploaded before the switch to public/uploads.
 * Stored paths (e.g. "properties/abc.jpg") stay the same, so no database change is needed.
 */
Artisan::command('uploads:move {--dry-run : List what would move without moving anything}', function () {
    $sources = [
        storage_path('app/public') => ['properties', 'owners', 'avatars'],
        storage_path('app/private') => ['transaction-documents'],
    ];
    $target = public_path('uploads');
    $moved = $skipped = 0;

    foreach ($sources as $root => $folders) {
        foreach ($folders as $folder) {
            $dir = $root.DIRECTORY_SEPARATOR.$folder;
            if (! is_dir($dir)) {
                continue;
            }
            foreach (\Illuminate\Support\Facades\File::allFiles($dir) as $file) {
                $relative = $folder.'/'.str_replace('\\', '/', $file->getRelativePathname());
                $dest = $target.'/'.$relative;
                if (file_exists($dest)) {
                    $skipped++;
                    continue;
                }
                $this->line(($this->option('dry-run') ? '[dry run] ' : '').$relative);
                if (! $this->option('dry-run')) {
                    \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($dest));
                    \Illuminate\Support\Facades\File::move($file->getPathname(), $dest);
                }
                $moved++;
            }
        }
    }

    $this->info(($this->option('dry-run') ? 'Would move' : 'Moved')." {$moved} file(s) to public/uploads".($skipped ? ", skipped {$skipped} already there" : '').'.');
})->purpose('Move previously uploaded files from storage/ into public/uploads');
