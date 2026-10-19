@extends('errors.layout')

@section('code', '503')
@section('title', __('Maintenance en cours'))
@section('message')
    {{ __('Le site est momentanément en maintenance. Merci de revenir dans quelques minutes.') }}
@endsection
