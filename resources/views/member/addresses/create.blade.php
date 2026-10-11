@extends('layouts.member')

@section('title', __('shop.addresses.add'))

@section('content')
<h1 class="h4 fw-bold mb-3" style="color:var(--fg-blue);">📍 {{ __('shop.addresses.add') }}</h1>
<form method="POST" action="{{ route('member.addresses.store') }}">
    @csrf
    @include('member.addresses._form', ['address' => null])
</form>
@endsection
