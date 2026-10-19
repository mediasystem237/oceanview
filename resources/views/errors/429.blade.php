@extends('errors.layout')

@section('code', '429')
@section('title', __('Trop de tentatives'))
@section('message')
    {{ __('Merci de patienter une minute avant de réessayer.') }}
@endsection
