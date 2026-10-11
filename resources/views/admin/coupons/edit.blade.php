@extends('layouts.admin')

@section('title', __('Edit'))
@section('page_title', __('Edit').' '.$coupon->code)

@section('content')
<form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
    @csrf @method('PUT')
    @include('admin.coupons._form', ['coupon' => $coupon])
</form>
@endsection
