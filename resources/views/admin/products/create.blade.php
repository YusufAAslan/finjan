@extends('layouts.admin')

@section('title', __('Add') . ' ' . __('Products'))
@section('page_title', __('Add') . ' ' . __('Products'))

@section('content')
<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
    @csrf
    @include('admin.products._form')
</form>
@endsection
