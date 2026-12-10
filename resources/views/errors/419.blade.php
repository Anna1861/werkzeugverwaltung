@extends('errors.layout')

@section('code', '419')
@section('icon', 'refresh')
@section('title', 'Sitzung abgelaufen')
@section('message', 'Ihre Sitzung ist abgelaufen. Bitte laden Sie die Seite neu und versuchen Sie es erneut.')

@section('actions')
    <x-button :href="url()->previous()">Seite neu laden</x-button>
    <x-button variant="secondary" :href="url('/login')">Zur Anmeldung</x-button>
@endsection
