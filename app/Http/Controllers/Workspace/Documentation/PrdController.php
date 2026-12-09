<?php

namespace App\Http\Controllers\Workspace\Documentation;

class PrdController extends BaseDocCategoryController
{
    protected function docType(): string
    {
        return 'prd';
    }

    protected function viewPrefix(): string
    {
        return 'workspace.documentation.prd';
    }

    protected function routeName(): string
    {
        return 'workspace.documentation.prd';
    }
}
