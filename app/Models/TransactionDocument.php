<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionDocument extends Model
{
    public const CATEGORIES = ['contract', 'id_document', 'payment_receipt', 'title_deed', 'valuation', 'other'];

    protected $guarded = ['id'];

    protected $casts = ['visible_to_client' => 'boolean'];

    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function getSizeLabelAttribute(): string
    {
        $kb = $this->size / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1).' MB' : max(1, (int) round($kb)).' KB';
    }

    public function getIconAttribute(): string
    {
        return match (strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION))) {
            'pdf' => 'file-earmark-pdf',
            'jpg', 'jpeg', 'png', 'webp' => 'file-earmark-image',
            'doc', 'docx' => 'file-earmark-word',
            'xls', 'xlsx', 'csv' => 'file-earmark-spreadsheet',
            default => 'file-earmark-text',
        };
    }
}
