@extends('layouts.member')

@section('title', __('Edit'))

@section('content')
<h1 class="h4 fw-bold mb-3" style="color:var(--fg-blue);">📍 {{ __('Edit') }}</h1>
<form method="POST" action="{{ route('member.addresses.update', $address->id) }}">
    @csrf @method('PUT')
    @include('member.addresses._form', ['address' => $address])
</form>
@endsection
