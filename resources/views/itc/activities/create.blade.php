@extends('layouts.talentsys')

@section('title', __('Create Activity'))

@section('content')
@include('itc.activities._form', ['activity' => null, 'action' => route('itc.activities.store'), 'method' => 'POST'])
@endsection
