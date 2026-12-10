<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Deal room: contracts, IDs and receipts attached to a transaction.
 * Files live in public/uploads/transaction-documents, where an .htaccess file blocks direct
 * web access; they are only served through download() after the permission checks.
 */
class TransactionDocumentController extends Controller
{
    private const DISK = 'uploads';

    public function store(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        abort_unless($transaction->hasParty($user), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(TransactionDocument::CATEGORIES)],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv'],
            'visible_to_client' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        // Read name and size before move(): the temp file is gone afterwards.
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();
        $doc = $transaction->documents()->create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'path' => upload_file($file, 'transaction-documents/'.$transaction->id),
            'original_name' => $originalName,
            'size' => $size,
            // Clients always share what they upload; staff decide.
            'visible_to_client' => $user->isClient() || $request->boolean('visible_to_client'),
        ]);

        foreach ($transaction->parties($user) as $party) {
            if ($party->isClient() && ! $doc->visible_to_client) {
                continue;
            }
            alert_users($party, 'New document on '.$transaction->reference, $doc->title.' ('.label($doc->category).') uploaded by '.$user->name.'.',
                self::dealUrl($transaction, $party), 'file-earmark-arrow-up', 'info');
        }

        return back()->with('success', 'Document “'.$doc->title.'” uploaded.');
    }

    public function download(Request $request, Transaction $transaction, TransactionDocument $document)
    {
        $user = $request->user();
        abort_unless($document->transaction_id === $transaction->id && $transaction->hasParty($user), 404);
        abort_if($user->isClient() && ! $document->visible_to_client, 403);
        abort_unless(Storage::disk(self::DISK)->exists($document->path), 404);

        return Storage::disk(self::DISK)->download($document->path, $document->original_name);
    }

    public function destroy(Request $request, Transaction $transaction, TransactionDocument $document)
    {
        $user = $request->user();
        abort_unless($document->transaction_id === $transaction->id, 404);
        abort_unless($user->isAdmin() || $document->user_id === $user->id, 403);

        Storage::disk(self::DISK)->delete($document->path);
        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    public static function dealUrl(Transaction $t, $user): string
    {
        return match (true) {
            $user->isClient() => route('client.transactions.show', $t),
            $user->isPartner() => route('partner.transactions.show', $t),
            $user->isAdmin() => route('admin.transactions.show', $t),
            default => route('agent.transactions.show', $t),
        };
    }
}
