<?php

namespace App\Http\Controllers\Workspace\Documentation;

/**
 * @route POST /workspace/documentation/api-data/blueprints (workspace.documentation.blueprints.store) -> store()
 * @route PUT /workspace/documentation/api-data/blueprints/{document} (workspace.documentation.blueprints.update) -> update()
 * @route DELETE /workspace/documentation/api-data/blueprints/{document} (workspace.documentation.blueprints.destroy) -> destroy()
 * @route GET /workspace/documentation/blueprints (workspace.documentation.blueprints) -> index()
 * @route GET /workspace/documentation/blueprints/async (workspace.documentation.blueprints.async) -> indexAsync()
 */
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
