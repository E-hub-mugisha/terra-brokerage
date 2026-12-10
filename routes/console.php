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
    $target = rtrim(\Illuminate\Support\Facades\Storage::disk('uploads')->path(''), '\\/');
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

    $this->info(($this->option('dry-run') ? 'Would move' : 'Moved')." {$moved} file(s) to {$target}".($skipped ? ", skipped {$skipped} already there" : '').'.');
})->purpose('Move previously uploaded files from storage/ into the uploads folder');

/*
 * Run on the server when uploaded images do not show: prints where uploads are saved and the
 * address they are linked at, makes sure the folder is writable, and puts the protective
 * .htaccess files in place (needed when UPLOADS_PATH points outside public/).
 */
Artisan::command('uploads:check', function () {
    $root = rtrim(\Illuminate\Support\Facades\Storage::disk('uploads')->path(''), '\\/');

    $this->line('Uploads folder : '.$root);
    $this->line(config('filesystems.disks.uploads.url')
        ? 'Linked at      : '.upload_url('example.jpg').' (UPLOADS_URL)'
        : 'Linked at      : worked out on each visit from the web server document root');

    \Illuminate\Support\Facades\File::ensureDirectoryExists($root.'/transaction-documents');
    foreach (['.htaccess', 'transaction-documents/.htaccess'] as $rule) {
        $from = public_path('uploads/'.$rule);
        $to = $root.'/'.$rule;
        if (is_file($from) && ! is_file($to)) {
            copy($from, $to);
            $this->line('Added          : '.$rule);
        }
    }

    if (! is_writable($root)) {
        $this->error('PHP cannot write to the uploads folder: fix its permissions (e.g. 755).');

        return 1;
    }

    $count = collect(\Illuminate\Support\Facades\File::allFiles($root))->count();
    $this->info("OK: writable, {$count} file(s) stored.");
    $this->line('If images still do not show, right-click a broken image > "Open image in new tab" and compare its address with this folder.');
    $this->line('Set UPLOADS_PATH (where files are saved) or UPLOADS_URL (their address) in .env to fix a mismatch.');

    return 0;
})->purpose('Show where uploads are saved and linked, and check the folder is ready');
