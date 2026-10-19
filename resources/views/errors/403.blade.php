@extends('errors.layout')

@section('code', '403')
@section('title', __('Accès refusé'))
@section('message')
    {{ $exception->getMessage() ?: __('Vous n\'avez pas les droits nécessaires pour afficher cette page.') }}
@endsection
