@extends('errors.layout')

@section('code', '404')
@section('title', __('Page introuvable'))
@section('message')
    {{ __('Cette page n\'existe pas ou a été déplacée. Les hébergements et la réservation restent accessibles depuis l\'accueil.') }}
@endsection
