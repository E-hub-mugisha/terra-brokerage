<?php

use App\Models\Setting;

if (! function_exists('upload_url')) {
    /**
     * Public URL for a file on the "uploads" disk; external URLs pass through.
     * The base is the disk's "url" (UPLOADS_URL): a full URL is used as is, a path such as
     * "/uploads" is joined to the address the site is being visited at.
     */
    function upload_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $path)) {
            return $path;
        }

        $base = rtrim(config('filesystems.disks.uploads.url') ?: '/uploads', '/');
        $relative = implode('/', array_map('rawurlencode', explode('/', ltrim(str_replace('\\', '/', $path), '/'))));

        return preg_match('#^(https?:)?//#i', $base) ? $base.'/'.$relative : asset(ltrim($base, '/').'/'.$relative);
    }
}

if (! function_exists('upload_file')) {
    /**
     * Save an uploaded file under public/uploads/{folder} with the native move() method
     * and return its path relative to public/uploads (e.g. "properties/abc123.jpg").
     */
    function upload_file(\Illuminate\Http\UploadedFile $file, string $folder): string
    {
        $folder = trim($folder, '/');
        $name = $file->hashName(); // random name + extension guessed from the contents
        $file->move(\Illuminate\Support\Facades\Storage::disk('uploads')->path($folder), $name);

        return $folder.'/'.$name;
    }
}

if (! function_exists('money')) {
    function money($amount, ?string $currency = null): string
    {
        $currency ??= Setting::get('currency', 'RWF');

        return $currency.' '.number_format((float) $amount, 0);
    }
}

if (! function_exists('short_money')) {
    function short_money($amount): string
    {
        $a = (float) $amount;

        return match (true) {
            $a >= 1_000_000_000 => round($a / 1_000_000_000, 1).'B',
            $a >= 1_000_000 => round($a / 1_000_000, 1).'M',
            $a >= 1_000 => round($a / 1_000, 1).'K',
            default => number_format($a),
        };
    }
}

if (! function_exists('status_color')) {
    function status_color(?string $status): string
    {
        return match ($status) {
            'approved', 'active', 'completed', 'accepted', 'won', 'paid', 'confirmed', 'responded' => 'success',
            'pending', 'new', 'initiated', 'draft' => 'warning',
            'documentation', 'payment_pending', 'contacted', 'qualified', 'countered', 'approved_commission' => 'info',
            'negotiation' => 'primary',
            'rejected', 'cancelled', 'lost', 'suspended', 'expired' => 'danger',
            'sold', 'rented', 'withdrawn', 'closed' => 'secondary',
            default => 'secondary',
        };
    }
}

if (! function_exists('label')) {
    function label(?string $value): string
    {
        return ucwords(str_replace(['_', '-'], ' ', (string) $value));
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('alert_users')) {
    /**
     * Send an in-app notification. $users: User, id, collection/array of either (nulls ignored).
     * tone: navy | orange | success | danger | info
     */
    function alert_users($users, string $title, ?string $body = null, ?string $url = null, string $icon = 'bell', string $tone = 'navy'): void
    {
        $list = collect(is_iterable($users) && ! $users instanceof \Illuminate\Database\Eloquent\Model ? $users : [$users])
            ->filter()
            ->map(fn ($u) => $u instanceof \App\Models\User ? $u : \App\Models\User::find($u))
            ->filter()
            ->unique('id')
            ->reject(fn ($u) => auth()->check() && $u->id === auth()->id());

        if ($list->isNotEmpty()) {
            \Illuminate\Support\Facades\Notification::send($list, new \App\Notifications\PlatformAlert($title, $body, $url, $icon, $tone));
        }
    }
}

if (! function_exists('admins')) {
    function admins()
    {
        return \App\Models\User::role('admin')->active()->get();
    }
}

if (! function_exists('stars')) {
    /** Bootstrap-icon star markup for a 0–5 rating. */
    function stars(?float $rating): string
    {
        $rating = (float) $rating;
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $icon = $rating >= $i ? 'star-fill' : ($rating >= $i - 0.5 ? 'star-half' : 'star');
            $html .= '<i class="bi bi-'.$icon.'"></i>';
        }

        return '<span class="stars" aria-label="'.number_format($rating, 1).' out of 5">'.$html.'</span>';
    }
}
