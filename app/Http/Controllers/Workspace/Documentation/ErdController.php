<?php

namespace App\Http\Controllers\Workspace\Documentation;

class ErdController extends BaseDocCategoryController
{
    protected function docType(): string
    {
        return 'erd';
    }

    protected function viewPrefix(): string
    {
        return 'workspace.documentation.erd';
    }

    protected function routeName(): string
    {
        return 'workspace.documentation.erd';
    }
}
