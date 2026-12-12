<?php

namespace Elemacy\Modules\ThemeBuilder\Controllers;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Response;
use Elemacy\Modules\ThemeBuilder\DTO\CreateTemplateDTO;
use Elemacy\Modules\ThemeBuilder\DTO\TemplateListFilterDTO;
use Elemacy\Modules\ThemeBuilder\DTO\UpdateTemplateDTO;
use Elemacy\Modules\ThemeBuilder\Requests\CreateTemplateRequest;
use Elemacy\Modules\ThemeBuilder\Requests\UpdateTemplateRequest;
use Elemacy\Modules\ThemeBuilder\Resources\TemplateListResource;
use Elemacy\Modules\ThemeBuilder\Resources\TemplateResource;
use Elemacy\Modules\ThemeBuilder\Services\TemplateService;
use Elemacy\Modules\ThemeBuilder\Services\ThemeBuilderManager;

/**
 * REST controller for listing and managing Theme Builder templates.
 *
 * @since 1.0.0
 */
class ThemeBuilderController
{
    /**
     * Service that reads and writes theme templates.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    protected $service;

    /**
     * Stores the template service.
     *
     * @since 1.0.0
     */
    public function __construct(TemplateService $service)
    {
        $this->service = $service;
    }

    /**
     * Responds with the template types an author can create.
     *
     * @since 1.0.0
     */
    public function types()
    {
        return Response::create()->json([
            'data' => ThemeBuilderManager::instance()->get_available_template_types(),
        ]);
    }

    /**
     * Responds with a filtered, paginated list of templates.
     *
     * @since 1.0.0
     */
    public function index(Request $request)
    {
        $filter_dto = TemplateListFilterDTO::from_array($request->all());
        $result = $this->service->get_all($filter_dto);

        return Response::create()->json([
            'data' => [
                'results' => TemplateListResource::collection($result->items),
                'pagination' => $result->pagination(),
            ],
            'message' => __('Templates retrieved successfully', 'elemacy'),
        ]);
    }

    /**
     * Responds with a single template.
     *
     * @since 1.0.0
     */
    public function show(Request $request, $id)
    {
        $template = $this->service->get_or_fail((int) $id);

        return Response::create()->json([
            'data' => TemplateResource::make($template),
            'message' => __('Template retrieved successfully', 'elemacy'),
        ]);
    }

    /**
     * Creates a template from the validated request.
     *
     * @since 1.0.0
     */
    public function store(CreateTemplateRequest $request)
    {
        $template = $this->service->create(CreateTemplateDTO::from_array($request->clean()));

        return Response::create()->json([
            'message' => __('Template created successfully', 'elemacy'),
            'data' => TemplateResource::make($template),
        ], Response::CREATED);
    }

    /**
     * Updates a template from the validated request.
     *
     * @since 1.0.0
     */
    public function update(UpdateTemplateRequest $request, $id)
    {
        $template = $this->service->update((int) $id, UpdateTemplateDTO::from_array($request->clean()));

        return Response::create()->json([
            'message' => __('Template updated successfully', 'elemacy'),
            'data' => TemplateResource::make($template),
        ]);
    }

    /**
     * Duplicates a template and responds with the copy.
     *
     * @since 1.0.0
     */
    public function duplicate(Request $request, $id)
    {
        $template = $this->service->duplicate((int) $id);

        return Response::create()->json([
            'message' => __('Template duplicated successfully', 'elemacy'),
            'data' => TemplateResource::make($template),
        ], Response::CREATED);
    }

    /**
     * Permanently deletes a template.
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
