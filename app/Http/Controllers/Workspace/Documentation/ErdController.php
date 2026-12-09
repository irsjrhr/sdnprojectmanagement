<?php

namespace App\Http\Controllers\Workspace\Documentation;

/**
 * @route POST /workspace/documentation/api-data/erd (workspace.documentation.erd.store) -> store()
 * @route PUT /workspace/documentation/api-data/erd/{document} (workspace.documentation.erd.update) -> update()
 * @route DELETE /workspace/documentation/api-data/erd/{document} (workspace.documentation.erd.destroy) -> destroy()
 * @route GET /workspace/documentation/erd (workspace.documentation.erd) -> index()
 * @route GET /workspace/documentation/erd/async (workspace.documentation.erd.async) -> indexAsync()
 */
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
