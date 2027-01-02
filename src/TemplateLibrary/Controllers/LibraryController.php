<?php

namespace Elemacy\TemplateLibrary\Controllers;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Response;
use Elemacy\TemplateLibrary\DTO\BlockTemplateListFilterDTO;
use Elemacy\TemplateLibrary\DTO\CreateBlockTemplateDTO;
use Elemacy\TemplateLibrary\DTO\UpdateBlockTemplateDTO;
use Elemacy\TemplateLibrary\Requests\CreateBlockTemplateRequest;
use Elemacy\TemplateLibrary\Requests\UpdateBlockTemplateRequest;
use Elemacy\TemplateLibrary\Resources\BlockTemplateResource;
use Elemacy\TemplateLibrary\Services\BlockTemplateService;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * REST controller for listing and managing block templates.
 *
 * @since 1.0.0
 */
class LibraryController
{
    /**
     * Service that reads and writes block templates.
     *
     * @since 1.0.0
     *
     * @var BlockTemplateService
     */
    protected BlockTemplateService $service;

    /**
     * Stores the block template service.
     *
     * @since 1.0.0
     */
    public function __construct(BlockTemplateService $service)
    {
        $this->service = $service;
    }

    /**
     * Responds with the registered block template types.
     *
     * @since 1.0.0
     */
    public function types()
    {
        $types = array_map(
            static fn ($definition): array => [
                'value' => $definition->name,
                'label' => $definition->label,
            ],
            TypeRegistry::instance()->by_group(BlockTemplateService::GROUP)
        );

        return Response::create()->json([
            'data' => array_values($types),
        ]);
    }

    /**
     * Responds with a filtered, paginated list of block templates.
     *
     * @since 1.0.0
     */
    public function index(Request $request)
    {
        $result = $this->service->get_all(BlockTemplateListFilterDTO::from_array($request->all()));

        return Response::create()->json([
            'data' => [
                'results' => BlockTemplateResource::collection($result->items),
                'pagination' => $result->pagination(),
            ],
            'message' => __('Templates retrieved successfully', 'elemacy'),
        ]);
    }

    /**
     * Responds with a single block template.
     *
     * @since 1.0.0
     */
    public function show(Request $request, $id)
    {
        $template = $this->service->get_or_fail((int) $id);

        return Response::create()->json([
            'data' => BlockTemplateResource::make($template),
            'message' => __('Template retrieved successfully', 'elemacy'),
        ]);
    }

    /**
     * Creates a block template from the validated request.
     *
     * @since 1.0.0
     */
    public function store(CreateBlockTemplateRequest $request)
    {
        $template = $this->service->create(CreateBlockTemplateDTO::from_array($request->clean()));

        return Response::create()->json([
            'message' => __('Template created successfully', 'elemacy'),
            'data' => BlockTemplateResource::make($template),
        ], Response::CREATED);
    }

    /**
     * Updates a block template from the validated request.
     *
     * @since 1.0.0
     */
    public function update(UpdateBlockTemplateRequest $request, $id)
    {
        $template = $this->service->update((int) $id, UpdateBlockTemplateDTO::from_array($request->clean()));

        return Response::create()->json([
            'message' => __('Template updated successfully', 'elemacy'),
            'data' => BlockTemplateResource::make($template),
        ]);
    }

    /**
     * Duplicates a block template and responds with the copy.
     *
     * @since 1.0.0
     */
    public function duplicate(Request $request, $id)
    {
        $template = $this->service->duplicate((int) $id);

        return Response::create()->json([
            'message' => __('Template duplicated successfully', 'elemacy'),
            'data' => BlockTemplateResource::make($template),
        ], Response::CREATED);
    }

    /**
     * Permanently deletes a block template.
     *
     * @since 1.0.0
     */
    public function destroy(Request $request, $id)
    {
        $this->service->delete((int) $id);

        return Response::create()->json([
            'message' => __('Template deleted successfully', 'elemacy'),
        ]);
    }
}
