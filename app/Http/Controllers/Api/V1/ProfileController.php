<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Profile\UpdateProfileAction;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;

class ProfileController
{
    use ApiResponse;

    public function update(
        UpdateProfileRequest $request,
        UpdateProfileAction $action
    ) {
        $user = $action->execute(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            __('api.profile.updated'),
            [
                'user' => new UserResource($user),
            ]
        );
    }
}
