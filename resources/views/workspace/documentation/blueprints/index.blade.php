@extends('layouts.app')

@php
    $pageTitle = 'Architecture & System Blueprints - Documentation - Syncboard';
    $currentPage = 'blueprints';
    $currentModule = 'workspace';
@endphp

@section('content')
    @include('workspace.documentation.partials.category_shell', [
        'heading' => 'Architecture & System Blueprints',
        'subheading' => 'Diagram infrastruktur cloud, CI/CD pipeline, dan topologi jaringan',
        'shortLabel' => 'Blueprint',
        'badgeBg' => 'linear-gradient(135deg, #8b5cf6, #6d28d9)',
        'icon' => 'fa-solid fa-layer-group',
        'routeName' => 'workspace.documentation.blueprints',
        'projects' => $projects,
    ])
@endsection

@include('workspace.documentation.partials.category_scripts', [
    'routeName' => 'workspace.documentation.blueprints',
    'baseApiUrl' => url('workspace/documentation/api-data/blueprints'),
    'shortLabel' => 'Blueprint',
])
