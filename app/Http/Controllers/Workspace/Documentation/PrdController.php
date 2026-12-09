<?php

namespace App\Http\Controllers\Workspace\Documentation;

/**
 * @route POST /workspace/documentation/api-data/prd (workspace.documentation.prd.store) -> store()
 * @route PUT /workspace/documentation/api-data/prd/{document} (workspace.documentation.prd.update) -> update()
 * @route DELETE /workspace/documentation/api-data/prd/{document} (workspace.documentation.prd.destroy) -> destroy()
 * @route GET /workspace/documentation/prd (workspace.documentation.prd) -> index()
 * @route GET /workspace/documentation/prd/async (workspace.documentation.prd.async) -> indexAsync()
 */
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
