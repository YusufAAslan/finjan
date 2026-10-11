@extends('layouts.admin')

@section('title', __('shop.coupons.add'))
@section('page_title', __('shop.coupons.add'))

@section('content')
<form method="POST" action="{{ route('admin.coupons.store') }}">
    @csrf
    @include('admin.coupons._form', ['coupon' => null])
</form>
@endsection
