@extends('layouts.panel')

@section('title', 'Company Terms & Policies')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h4 class="mb-1 font-weight-bold">Company Terms & Conditions</h4>
                    <p class="text-muted small mb-0">Manage terms, policies, drafts, and employee acceptance tracking.</p>
                </div>
                <div>
                    <a href="{{ route('terms.show') }}" target="_blank" class="btn btn-primary rounded-pill px-3 shadow-sm">
                        <i class="fas fa-external-link-alt me-1"></i> Preview Policy Page
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list me-2 text-primary"></i> Versions History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Version</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                    <th>Effective Date</th>
                                    <th>Acceptances</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($termsVersions as $version)
                                <tr>
                                    <td><span class="badge bg-secondary">v{{ $version->version }}</span></td>
                                    <td>{{ $version->title }}</td>
                                    <td>
                                        @if($version->status === 'published')
                                            <span class="badge bg-success">Published</span>
                                        @elseif($version->status === 'draft')
                                            <span class="badge bg-warning text-dark">Draft</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucfirst($version->status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $version->effective_at ? $version->effective_at->format('d M Y') : 'N/A' }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $version->acceptances_count ?? 0 }} employees</span></td>
                                    <td>
                                        @if($version->status === 'draft')
                                            <form method="POST" action="{{ route('terms.drafts.publish', $version->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Publish</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No terms versions created yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
