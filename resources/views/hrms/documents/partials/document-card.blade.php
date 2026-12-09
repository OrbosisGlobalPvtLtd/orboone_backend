{{--
From Uiverse.io by Cobp - https://uiverse.io/Cobp/mighty-pig-13
MIT License, Copyright (c) Cobp (Fabio Cobb)
--}}
@php
    $fileExists = $policy->file_path && \Illuminate\Support\Facades\Storage::disk('private')->exists($policy->file_path);
    $isAdmin = auth()->user() && auth()->user()->isAdmin();
    $ext = $policy->file_path ? strtoupper(pathinfo($policy->file_path, PATHINFO_EXTENSION)) : 'PDF';
    if (!in_array($ext, ['PDF', 'JPG', 'JPEG', 'PNG'], true)) {
        $ext = 'DOC';
    }
    $revDate = $policy->updated_at ? $policy->updated_at->format('M Y') : 'N/A';
@endphp

<div class="policy-card-item" data-title="{{ strtolower($policy->title) }}" data-category="{{ strtolower($policy->category ?? '') }}">
    <div class="pf-folder-wrap">
        <div class="pf-folder-file">
            {{-- Back Folder Tab Layer --}}
            <div class="pf-work-5"></div>

            {{-- Stacked Inner Document Sheets --}}
            <div class="pf-work-4"></div>
            <div class="pf-work-3"></div>
            <div class="pf-work-2">
                <div class="pf-sheet-preview">
                    <span class="pf-sheet-line pf-sheet-line-lg"></span>
                    <span class="pf-sheet-line pf-sheet-line-md"></span>
                </div>
            </div>

            {{-- Front Golden-Amber Folder Flap --}}
            <div class="pf-work-1">
                <div class="pf-flap-inner">
                    <div class="pf-flap-top">
                        <span class="pf-cat-pill">
                            <i class="fas {{ $ext === 'PDF' ? 'fa-file-pdf text-danger' : 'fa-file-image text-primary' }}"></i>
                            {{ $policy->category ?? 'General' }}
                        </span>
                        <span class="pf-rev-pill">Rev: {{ $revDate }}</span>
                    </div>

                    @if(!$fileExists)
                        <span class="pf-missing-badge">
                            <i class="fas fa-exclamation-triangle"></i> Missing File
                        </span>
                    @endif

                    <h5 class="pf-title" title="{{ $policy->title }}">
                        {{ $policy->title }}
                    </h5>

                    <div class="pf-actions">
                        @if ($fileExists)
                            <a href="{{ route('hrms.company-documents.preview', $policy->id) }}" target="_blank" class="pf-btn pf-btn-view" title="View Document" aria-label="View Document">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('hrms.company-documents.download', $policy->id) }}" class="pf-btn pf-btn-download" title="Download {{ $ext }}" aria-label="Download {{ $ext }}">
                                <i class="fas fa-download"></i>
                            </a>
                        @else
                            <button type="button" class="pf-btn pf-btn-disabled" disabled title="Document file is not uploaded yet." aria-label="View Unavailable">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                            <button type="button" class="pf-btn pf-btn-disabled" disabled title="Document file is not uploaded yet." aria-label="Download Unavailable">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        @endif

                        @if($isAdmin)
                            <form action="{{ route('documents.policies.destroy', $policy->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this document/policy?')" class="m-0 d-inline-flex">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="pf-btn-delete" title="Delete Document/Policy" aria-label="Delete Document">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
