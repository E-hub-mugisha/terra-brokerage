{{-- $transaction, $canUpdate (bool), $showCommissions (bool) --}}
@php
    $steps = ['initiated' => 'Initiated', 'documentation' => 'Documentation', 'payment_pending' => 'Payment', 'completed' => 'Completed'];
    $current = $transaction->status === 'cancelled' ? -1 : array_search($transaction->status, array_keys($steps));
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                    <div>
                        <div class="small text-muted">Reference</div>
                        <div class="fw-bold fs-5">{{ $transaction->reference }}</div>
                    </div>
                    <div class="text-end">
                        <x-status :value="$transaction->status" class="fs-6" />
                        <div class="small text-muted mt-1">Opened {{ $transaction->created_at->format('d M Y') }}</div>
                    </div>
                </div>
                @if ($transaction->status === 'cancelled')
                    <div class="alert alert-danger mb-0"><i class="bi bi-x-octagon me-1"></i> This transaction was cancelled {{ $transaction->closed_at?->diffForHumans() }}.</div>
                @else
                    <div class="stepper">
                        @foreach ($steps as $key => $lbl)
                            <div class="step {{ $loop->index < $current ? 'done' : ($loop->index === $current ? 'current' : '') }}">
                                <div class="circle">@if ($loop->index < $current || ($loop->index === $current && $key === 'completed'))<i class="bi bi-check-lg"></i>@else{{ $loop->iteration }}@endif</div>{{ $lbl }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body d-flex gap-3 align-items-center">
                <img src="{{ $transaction->property->cover_url }}" class="rounded" style="width:120px;height:90px;object-fit:cover" alt="">
                <div class="flex-grow-1">
                    <div class="fw-bold">{{ $transaction->property->title }}</div>
                    <div class="small text-muted">{{ $transaction->property->location_label }} · {{ $transaction->property->reference }}</div>
                    <div class="small mt-1">{{ label($transaction->type) }} · Asking {{ money($transaction->property->price) }}</div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Deal value</div>
                    <div class="fs-4 fw-bold text-terra">{{ money($transaction->amount) }}</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Progress timeline</div>
            <div class="card-body">
                <ul class="timeline mb-0">
                    @forelse ($transaction->updates as $u)
                        <li><span class="dot"></span>
                            <div class="d-flex justify-content-between"><x-status :value="$u->status" /><span class="small text-muted">{{ $u->created_at->format('d M Y, H:i') }}</span></div>
                            @if ($u->note)<div class="small mt-1">{{ $u->note }}</div>@endif
                            <div class="small text-muted">by {{ $u->user?->name ?? 'System' }}</div>
                        </li>
                    @empty
                        <li class="text-muted small">No updates yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Deal room documents --}}
        @php
            $viewer = auth()->user();
            $docs = $transaction->documents->when($viewer->isClient(), fn ($c) => $c->where('visible_to_client', true));
        @endphp
        <div class="card mt-4" id="documents">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-folder2-open me-1"></i> Deal documents <span class="text-muted fw-normal small">· {{ $docs->count() }}</span></span>
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#docUpload" aria-expanded="false"><i class="bi bi-upload"></i> Upload</button>
            </div>
            <div class="collapse {{ $errors->has('file') || $errors->has('title') ? 'show' : '' }}" id="docUpload">
                <form method="POST" action="{{ route('transactions.documents.store', $transaction) }}" enctype="multipart/form-data" class="card-body border-bottom bg-surface">@csrf
                    <div class="row g-2">
                        <div class="col-md-5"><label class="form-label">Title</label><input name="title" class="form-control" placeholder="e.g. Signed sale agreement" value="{{ old('title') }}" required></div>
                        <div class="col-md-3"><label class="form-label">Category</label>
                            <select name="category" class="form-select">@foreach (\App\Models\TransactionDocument::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category') === $c)>{{ label($c) }}</option>@endforeach</select></div>
                        <div class="col-md-4"><label class="form-label">File <span class="text-muted fw-normal">(PDF, image, Office · 10 MB)</span></label><input type="file" name="file" class="form-control" required></div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-2">
                        @unless ($viewer->isClient())
                            <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="visible_to_client" value="1" id="vis" checked><label class="form-check-label small" for="vis">Visible to client</label></div>
                        @endunless
                        <button class="btn btn-primary btn-sm ms-auto"><i class="bi bi-cloud-arrow-up"></i> Upload document</button>
                    </div>
                </form>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($docs as $doc)
                    <div class="list-group-item d-flex align-items-center gap-3">
                        <span class="doc-ico"><i class="bi bi-{{ $doc->icon }}"></i></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-navy text-truncate">{{ $doc->title }}</div>
                            <div class="small text-muted">{{ label($doc->category) }} · {{ $doc->size_label }} · {{ $doc->user?->name ?? 'Unknown' }} · {{ $doc->created_at->format('d M Y') }}
                                @unless ($viewer->isClient())@if (! $doc->visible_to_client)<span class="badge bg-secondary-subtle text-secondary-emphasis ms-1"><i class="bi bi-eye-slash"></i> Internal</span>@endif @endunless
                            </div>
                        </div>
                        <a href="{{ route('transactions.documents.download', [$transaction, $doc]) }}" class="btn btn-light btn-sm" title="Download"><i class="bi bi-download"></i></a>
                        @if ($viewer->isAdmin() || $doc->user_id === $viewer->id)
                            <form method="POST" action="{{ route('transactions.documents.destroy', [$transaction, $doc]) }}" data-confirm="Delete this document?">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                        @endif
                    </div>
                @empty
                    <x-empty icon="folder2" title="No documents yet" text="Upload the sale agreement, IDs, payment receipts or title deed so everyone works from the same file." />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if (auth()->user()->isClient() && $transaction->status === 'completed' && $transaction->agent)
            @php $review = $transaction->review; @endphp
            <div class="card mb-4 review-card">
                <div class="card-header"><i class="bi bi-star me-1"></i> {{ $review ? 'Your review' : 'Rate your agent' }}</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="{{ $transaction->agent->avatar_url }}" class="avatar-sm" alt="">
                        <div><div class="fw-semibold text-navy">{{ $transaction->agent->name }}</div><div class="small text-muted">How was your experience?</div></div>
                    </div>
                    <form method="POST" action="{{ route('client.transactions.review', $transaction) }}">@csrf
                        <div class="star-input mb-2" role="radiogroup" aria-label="Rating">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" name="rating" id="r{{ $i }}" value="{{ $i }}" @checked(old('rating', $review?->rating) == $i) required>
                                <label for="r{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}"><i class="bi bi-star-fill"></i></label>
                            @endfor
                        </div>
                        <textarea name="comment" rows="3" class="form-control mb-2" placeholder="What did they do well? (shown on their public profile)">{{ old('comment', $review?->comment) }}</textarea>
                        <button class="btn btn-accent w-100">{{ $review ? 'Update review' : 'Submit review' }}</button>
                    </form>
                </div>
            </div>
        @endif

        @if (auth()->user()->isClient() && $transaction->agent)
            <form method="POST" action="{{ route('messages.start') }}" class="mb-4">@csrf
                <input type="hidden" name="property_id" value="{{ $transaction->property_id }}">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-chat-left-text"></i> Message your agent</button>
            </form>
        @endif

        @if ($canUpdate ?? false)
            <div class="card mb-4 border border-success-subtle">
                <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i> Update deal stage</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('transactions.advance', $transaction) }}">@csrf
                        <select name="status" class="form-select mb-2">
                            @foreach (\App\Models\Transaction::STATUSES as $s)<option value="{{ $s }}" @selected($s === $transaction->status)>{{ label($s) }}</option>@endforeach
                        </select>
                        <textarea name="note" rows="3" class="form-control mb-2" placeholder="Note visible to the client (e.g. 'Sale agreement signed at notary')"></textarea>
                        <button class="btn btn-primary w-100">Save update</button>
                    </form>
                    <div class="form-text">Marking as <strong>Completed</strong> closes the listing and generates commissions.</div>
                </div>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header">Parties</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Client</span><span class="fw-semibold">{{ $transaction->client?->name ?? '—' }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Agent</span><span class="fw-semibold">{{ $transaction->agent?->name ?? '—' }}</span></li>
                @if ($transaction->partner)<li class="list-group-item d-flex justify-content-between"><span class="text-muted">Partner</span><span class="fw-semibold">{{ $transaction->partner->company_name ?? $transaction->partner->name }}</span></li>@endif
                @if ($transaction->agent)<li class="list-group-item d-flex justify-content-between"><span class="text-muted">Agent phone</span><span>{{ $transaction->agent->phone }}</span></li>@endif
            </ul>
        </div>

        @if ($showCommissions ?? false)
            <div class="card">
                <div class="card-header">Commission ({{ rtrim(rtrim(number_format($transaction->commission_rate, 2), '0'), '.') }}%)</div>
                <div class="card-body">
                    <div class="fs-5 fw-bold mb-2">{{ money($transaction->commission_amount) }}</div>
                    @forelse ($transaction->commissions as $c)
                        <div class="d-flex justify-content-between small py-1 border-top">
                            <span>{{ $c->user?->name ?? 'Terra (company)' }} <span class="text-muted">· {{ label($c->beneficiary) }}</span></span>
                            <span>{{ money($c->amount) }} <x-status :value="$c->status" /></span>
                        </div>
                    @empty
                        <div class="small text-muted">Commissions are generated when the deal is completed.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
