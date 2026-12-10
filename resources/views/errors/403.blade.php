@extends('errors.layout')

@section('code', '403')
@section('icon', 'lock')
@section('title', 'Keine Berechtigung')
@section('message')
    @php($reason = $exception?->getMessage())
    @if ($reason && ! in_array($reason, ['This action is unauthorized.', 'Sie sind für diese Aktion nicht berechtigt.'], true))
        {{ $reason }}
    @else
        Für diese Seite oder Aktion fehlt Ihrer Rolle die Berechtigung.
    @endif
@endsection
