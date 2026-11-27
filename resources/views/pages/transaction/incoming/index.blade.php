@extends('layout.main')

@section('content')
<x-breadcrumb
    :values="[__('menu.transaction.menu'), __('menu.transaction.incoming_letter')]">
    <a href="{{ route('transaction.incoming.create') }}" class="btn btn-primary">{{ __('menu.general.create') }}</a>
</x-breadcrumb>

{{-- Filter and Search Section --}}
<div class="card mb-4">
    <div class="card-body">
        <form id="filter-form" method="GET" action="{{ route('transaction.incoming.index') }}" class="row g-3">
            {{-- Search inputs on the first row --}}
            <div class="col-md-6">
                <label for="search_reference" class="form-label">Cari Nomor Surat</label>
                <input type="text"
                    class="form-control"
                    id="search_reference"
                    name="search_reference"
                    value="{{ request('search_reference') }}"
                    placeholder="Cari nomor surat...">
            </div>

            <div class="col-md-6">
                <label for="search_subject" class="form-label">Cari Perihal</label>
                <input type="text"
                    class="form-control"
                    id="search_subject"
                    name="search_subject"
                    value="{{ request('search_subject') }}"
                    placeholder="Cari perihal...">
            </div>

            {{-- Date range inputs on the second row --}}
            <div class="col-md-4">
                <label for="start_date" class="form-label">Tanggal Awal</label>
                <input type="date"
                    class="form-control"
                    id="start_date"
                    name="start_date"
                    value="{{ request('start_date') }}">
            </div>

            <div class="col-md-4">
                <label for="end_date" class="form-label">Tanggal Akhir</label>
                <input type="date"
                    class="form-control"
                    id="end_date"
                    name="end_date"
                    value="{{ request('end_date') }}">
            </div>
            
            {{-- Classification and buttons on the third row --}}
            <div class="col-md-4">
                <label for="classification_code" class="form-label">Klasifikasi</label>
                <select class="form-select" id="classification_code" name="classification_code">
                    <option value="all" {{ (request('classification_code') == 'all' || !request('classification_code')) ? 'selected' : '' }}>
                        Semua
                    </option>
                    @foreach($classifications as $classification)
                    <option value="{{ $classification->code }}"
                        {{ request('classification_code') == $classification->code ? 'selected' : '' }}>
                        {{ $classification->code }} - {{ $classification->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-12 mt-4 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-filter me-1"></i> Saring
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Results Info and Reset Filter Button --}}
@if(request('search_reference') || request('search_subject') || request('start_date') || request('end_date') || (request('classification_code') && request('classification_code') != 'all'))
<div class="alert alert-info d-flex justify-content-between align-items-center">
    <div>
        <i class="fas fa-info-circle"></i>
        Menampilkan hasil untuk:
        @if(request('search_reference'))
        <strong>Nomor Surat:</strong> "{{ request('search_reference') }}"
        @endif
        @if(request('search_subject'))
        @if(request('search_reference')) | @endif
        <strong>Perihal:</strong> "{{ request('search_subject') }}"
        @endif
        @if(request('start_date') && request('end_date'))
        @if(request('search_reference') || request('search_subject')) | @endif
        <strong>Rentang Tanggal:</strong> {{ request('start_date') }} s/d {{ request('end_date') }}
        @endif
        @if(request('classification_code') && request('classification_code') != 'all')
        @if(request('search_reference') || request('search_subject') || request('start_date') || request('end_date')) | @endif
        @php
        $selectedClassification = $classifications->where('code', request('classification_code'))->first();
        @endphp
        <strong>Klasifikasi:</strong> {{ $selectedClassification->code }} - {{ $selectedClassification->name }}
        @endif
    </div>
    <a href="{{ route('transaction.incoming.index') }}" class="btn btn-sm btn-outline-info">
        <i class="fas fa-sync me-1"></i> Reset Filter
    </a>
</div>
@endif

{{-- Letters List --}}
<div class="row">
@forelse($data as $letter)
    <div class="col-12 mb-3">
        <x-letter-card :letter="$letter" />
    </div>
@empty
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    Tidak ada surat yang ditemukan.
</div>
@endforelse
</div>

{{-- Pagination --}}
<div class="mt-4">
    {!! $data->appends(request()->query())->links() !!}
</div>
@endsection

@push('scripts')
<script>
    // There is no download all code to be executed.
</script>
@endpush