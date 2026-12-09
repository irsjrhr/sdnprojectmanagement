@extends('layouts.app')

@php
    $pageTitle = 'Entity Relationship Diagram (ERD) - Documentation - Syncboard';
    $currentPage = 'erd';
    $currentModule = 'workspace';
@endphp

@section('content')
    @include('workspace.documentation.partials.category_shell', [
        'heading' => 'Entity Relationship Diagram (ERD)',
        'subheading' => 'Struktur relasi tabel database, foreign keys, dan indeks skema proyek',
        'shortLabel' => 'ERD',
        'badgeBg' => 'linear-gradient(135deg, #10b981, #047857)',
        'icon' => 'fa-solid fa-diagram-project',
        'routeName' => 'workspace.documentation.erd',
        'projects' => $projects,
    ])
@endsection

@include('workspace.documentation.partials.category_scripts', [
    'routeName' => 'workspace.documentation.erd',
    'baseApiUrl' => url('workspace/documentation/api-data/erd'),
    'shortLabel' => 'ERD',
])
