@extends('errors.layout')

@section('code', '410')
@section('title', __('Lien expiré'))
@section('message')
    {{ $exception->getMessage() ?: __('Ce lien n\'est plus valide. Demandez-en un nouveau à la personne qui vous l\'a envoyé.') }}
@endsection
