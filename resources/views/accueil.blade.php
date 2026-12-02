@extends('layouts.app')

@section('titre', 'Accueil | OutDoor')

@section('contenu')
   <div class="conteneur">
    <div>@include('partials.etoiles', ['note' => 4.5])</div>
    <div>@include('partials.etoiles', ['note' => 2])</div>
    <div>@include('partials.etoiles', ['note' => null])</div>
</div>
@endsection