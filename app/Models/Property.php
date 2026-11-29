<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Property extends Model
{
    public const TYPES = ['house', 'apartment', 'villa', 'land', 'commercial', 'office'];
    public const PURPOSES = ['sale', 'rent'];
    public const STATUSES = ['draft', 'pending', 'approved', 'rejected', 'sold', 'rented'];
    public const DISTRICTS = ['Gasabo', 'Kicukiro', 'Nyarugenge', 'Bugesera', 'Rwamagana', 'Musanze', 'Rubavu', 'Huye', 'Muhanga', 'Kayonza'];
    public const FEATURES = ['Parking', 'Garden', 'Swimming Pool', 'Security', 'Furnished', 'Balcony', 'Water Tank', 'Solar Power', 'Generator', 'Gym', 'Elevator', 'CCTV', 'Servant Quarter', 'Fiber Internet'];

    /** Approximate district centres, used on the map when a listing has no exact coordinates. */
    public const DISTRICT_COORDS = [
        'Gasabo' => [-1.9180, 30.1130], 'Kicukiro' => [-1.9900, 30.1030], 'Nyarugenge' => [-1.9540, 30.0560],
        'Bugesera' => [-2.2040, 30.1500], 'Rwamagana' => [-1.9490, 30.4350], 'Musanze' => [-1.4990, 29.6340],
        'Rubavu' => [-1.6790, 29.2590], 'Huye' => [-2.5960, 29.7390], 'Muhanga' => [-2.0840, 29.7560],
        'Kayonza' => [-1.9000, 30.5100],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'is_featured' => 'boolean',
        'approved_at' => 'datetime',
        'price' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Property $p) {
            $p->reference ??= 'TRP-'.strtoupper(Str::random(6));
            $p->slug ??= Str::slug($p->title).'-'.strtolower(Str::random(5));
        });
    }

    public function getRouteKeyName(): string { return 'id'; }

    public function owner() { return $this->belongsTo(PropertyOwner::class, 'owner_id'); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function images() { return $this->hasMany(PropertyImage::class)->orderBy('sort'); }
    public function inquiries() { return $this->hasMany(Inquiry::class); }
    public function appointments() { return $this->hasMany(Appointment::class); }
    public function offers() { return $this->hasMany(Offer::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function conversations() { return $this->hasMany(Conversation::class); }
    public function savedBy() { return $this->belongsToMany(User::class, 'saved_properties')->withTimestamps(); }

    public function scopePublished($q) { return $q->where('status', 'approved'); }

    public function scopeFilter($q, array $f)
    {
        return $q
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', "%$v%")
                ->orWhere('district', 'like', "%$v%")->orWhere('sector', 'like', "%$v%")->orWhere('reference', 'like', "%$v%")))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($f['purpose'] ?? null, fn ($q, $v) => $q->where('purpose', $v))
            ->when($f['district'] ?? null, fn ($q, $v) => $q->where('district', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['min_price'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($f['max_price'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($f['bedrooms'] ?? null, fn ($q, $v) => $q->where('bedrooms', '>=', $v));
    }

    public function getCoverUrlAttribute(): string
    {
        $path = $this->cover_image ?: $this->images->first()?->path;
        if (! $path) {
            return 'https://picsum.photos/seed/terra'.$this->id.'/800/560';
        }

        return str_starts_with($path, 'http') ? $path : asset('storage/'.$path);
    }

    public function getPriceLabelAttribute(): string
    {
        return money($this->price).($this->purpose === 'rent' ? ' /month' : '');
    }

    public function getLocationLabelAttribute(): string
    {
        return collect([$this->sector, $this->district])->filter()->implode(', ');
    }

    /** Agent or partner responsible for the listing (for contact on the public site). */
    public function getContactPersonAttribute(): ?User
    {
        return $this->agent ?? $this->partner;
    }

    public function hasExactLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * [lat, lng, exact]. Without exact coordinates we fall back to the district centre, spread slightly
     * per listing so markers do not stack; the UI labels these as approximate.
     */
    public function mapPoint(): ?array
    {
        if ($this->hasExactLocation()) {
            return [$this->latitude, $this->longitude, true];
        }
        $c = self::DISTRICT_COORDS[$this->district] ?? null;
        if (! $c) {
            return null;
        }
        $h = crc32((string) $this->id);

        return [round($c[0] + (($h % 200) - 100) / 9000, 6), round($c[1] + ((($h >> 8) % 200) - 100) / 9000, 6), false];
    }

    /** Payload for map markers. */
    public function toMapMarker(): ?array
    {
        $pt = $this->mapPoint();

        return $pt ? [
            'lat' => $pt[0], 'lng' => $pt[1], 'exact' => $pt[2],
            'title' => $this->title, 'price' => $this->price_label, 'short' => short_money($this->price),
            'url' => route('properties.show', $this), 'img' => $this->cover_url,
            'meta' => trim(label($this->type).' · '.$this->location_label, ' ·'), 'purpose' => $this->purpose,
        ] : null;
    }

    /** Embeddable URL for YouTube/Vimeo tour links. */
    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (! $this->video_url) {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $this->video_url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~vimeo\.com/(\d+)~', $this->video_url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }
}
