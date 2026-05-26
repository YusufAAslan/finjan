@extends('layouts.admin')

@section('title', __('Edit') . ' – ' . $product->name_ar)
@section('page_title', __('Edit') . ' ' . __('Products'))

@section('content')
<form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    @include('admin.products._form')
</form>
@endsection
