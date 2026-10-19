@extends('errors.layout')

@section('code', '500')
@section('title', __('Une erreur est survenue'))
@section('message')
    {{ __('Un problème technique nous empêche d\'afficher cette page. Réessayez dans quelques instants ou contactez-nous sur WhatsApp.') }}
@endsection
