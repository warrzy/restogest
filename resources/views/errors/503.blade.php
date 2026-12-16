@extends('errors.layout')

@section('code', '503')
@section('title', isset($maintenanceMessage) ? 'Maintenance en cours' : 'Service indisponible')
@section('message', $maintenanceMessage ?? 'NABA RESTO est momentanément indisponible. Réessayez dans quelques instants.')
