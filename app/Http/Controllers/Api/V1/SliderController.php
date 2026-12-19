<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Slider\ListActiveSlidersAction;
use App\Http\Resources\SliderResource;
use App\Support\Keys;
use App\Traits\ApiResponse;

class SliderController
{
    use ApiResponse;

    public function index(ListActiveSlidersAction $action)
    {
        $sliders = $action->execute();

        return $this->success(
            __('api.sliders.list'),
            [
                Keys::sliders => SliderResource::collection($sliders),
            ]
        );
    }
}

