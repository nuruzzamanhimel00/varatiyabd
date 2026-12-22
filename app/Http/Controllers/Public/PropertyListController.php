<?php

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\PropertySearchRequest;
use Inertia\Response;

class PropertyListController extends PublicListController
{
    /**
     * The filtered, paginated list of public listings (`GET /properties`).
     */
    public function __invoke(PropertySearchRequest $request): Response
    {
        return $this->renderList(
            $request,
            $request->filters(),
            'properties.index',
            [],
            ['title' => __('discovery.seo.list.title'), 'description' => __('discovery.seo.list.description')],
        );
    }
}
