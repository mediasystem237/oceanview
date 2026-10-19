@extends('errors.layout')

@section('code', '419')
@section('title', __('Session expirée'))
@section('message')
    {{ __('Votre session a expiré par sécurité. Revenez en arrière, rechargez la page et renvoyez le formulaire.') }}
@endsection
