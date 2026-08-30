@extends('layouts.admin')

@section('title', __('staff.edit'))
@section('page_title', __('staff.edit'))

@section('content')
<form method="POST" action="{{ route('admin.staff.update', $staff) }}">
    @csrf @method('PUT')
    @include('admin.staff._form', ['staff' => $staff])
</form>
@endsection
