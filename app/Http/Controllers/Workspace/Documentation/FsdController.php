<?php

namespace App\Http\Controllers\Workspace\Documentation;

/**
 * @route POST /workspace/documentation/api-data/fsd (workspace.documentation.fsd.store) -> store()
 * @route PUT /workspace/documentation/api-data/fsd/{document} (workspace.documentation.fsd.update) -> update()
 * @route DELETE /workspace/documentation/api-data/fsd/{document} (workspace.documentation.fsd.destroy) -> destroy()
 * @route GET /workspace/documentation/fsd (workspace.documentation.fsd) -> index()
 * @route GET /workspace/documentation/fsd/async (workspace.documentation.fsd.async) -> indexAsync()
 */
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
