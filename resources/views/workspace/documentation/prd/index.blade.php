@extends('layouts.app')

@php
    $pageTitle = 'Product Requirements Document (PRD) - Documentation - Syncboard';
    $currentPage = 'prd';
    $currentModule = 'workspace';
@endphp

@section('content')
    @include('workspace.documentation.partials.category_shell', [
        'heading' => 'Product Requirements Document (PRD)',
        'subheading' => 'Fitur produk, user journey, acceptance criteria, dan roadmap terintegrasi dengan database',
        'shortLabel' => 'PRD',
        'badgeBg' => 'linear-gradient(135deg, #06b6d4, #0284c7)',
        'icon' => 'fa-regular fa-file-lines',
        'routeName' => 'workspace.documentation.prd',
        'projects' => $projects,
    ])
@endsection

@include('workspace.documentation.partials.category_scripts', [
    'routeName' => 'workspace.documentation.prd',
    'baseApiUrl' => url('workspace/documentation/api-data/prd'),
    'shortLabel' => 'PRD',
])
