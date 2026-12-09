<?php

namespace App\Http\Controllers\Workspace\Documentation;

class BlueprintsController extends BaseDocCategoryController
{
    protected function docType(): string
    {
        return 'blueprint';
    }

    protected function viewPrefix(): string
    {
        return 'workspace.documentation.blueprints';
    }

    protected function routeName(): string
    {
        return 'workspace.documentation.blueprints';
    }
}
