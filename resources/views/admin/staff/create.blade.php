@extends('layouts.admin')

@section('title', __('staff.create'))
@section('page_title', __('staff.create'))

@section('content')
<form method="POST" action="{{ route('admin.staff.store') }}">
    @csrf
    @include('admin.staff._form')
</form>
@endsection
