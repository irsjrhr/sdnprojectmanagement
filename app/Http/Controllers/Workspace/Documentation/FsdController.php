<?php

namespace App\Http\Controllers\Workspace\Documentation;

class FsdController extends BaseDocCategoryController
{
    protected function docType(): string
    {
        return 'fsd';
    }

    protected function viewPrefix(): string
    {
        return 'workspace.documentation.fsd';
    }

    protected function routeName(): string
    {
        return 'workspace.documentation.fsd';
    }
}
