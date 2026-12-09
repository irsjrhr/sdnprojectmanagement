@extends('layouts.app')

@php
    $pageTitle = 'Functional Specification Document (FSD) - Documentation - Syncboard';
    $currentPage = 'fsd';
    $currentModule = 'workspace';
@endphp

@section('content')
    @include('workspace.documentation.partials.category_shell', [
        'heading' => 'Functional Specification Document (FSD)',
        'subheading' => 'Spesifikasi logika teknis, arsitektur event, dan state machine terintegrasi dengan database',
        'shortLabel' => 'FSD',
        'badgeBg' => 'linear-gradient(135deg, #2563eb, #1d4ed8)',
        'icon' => 'fa-solid fa-file-code',
        'routeName' => 'workspace.documentation.fsd',
        'projects' => $projects,
    ])
@endsection

@include('workspace.documentation.partials.category_scripts', [
    'routeName' => 'workspace.documentation.fsd',
    'baseApiUrl' => url('workspace/documentation/api-data/fsd'),
    'shortLabel' => 'FSD',
])
