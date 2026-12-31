@extends('frontend.layouts.app')

@section('title')@include('frontend.categories.partials.page-title')@endsection

@if ($category?->meta_description)
    @push('styles')
        <meta name="description" content="{{ $category->meta_description }}">
    @endpush
@endif

@section('content')
    <div id="listing-page">
        @include('frontend.categories.partials.listing-page')
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/frontend/listing.js') }}"></script>
@endpush
