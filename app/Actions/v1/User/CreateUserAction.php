<?php

declare(strict_types=1);

namespace App\Actions\v1\User;

use App\DTOs\v1\User\CreateUserDto;
use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreateUserAction
{
    protected $element;

    public function __construct(User $element)
    {
        $this->element = $element;
    }

    public function execute(CreateUserDto $dto): JsonResponse
    {
        return $this
            ->createUser($dto)
            ->buildResponse();
    }

    protected function createUser(CreateUserDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $this->element->name = $dto->name;
            $this->element->email = $dto->email;
            $this->element->password = $dto->password;
            $this->element->role = $dto->role;
            $this->element->teacher_id = $dto->teacherId;
            $this->element->save();
            $this->element->syncLegacyRole();
            if ($this->element->role === 'apoderado') {
                (new LinkGuardianStudentsAction($this->element))->execute(new LinkGuardianStudentsDto($dto->studentIds));
            }
        });

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new UserResource($this->element->load(['students', 'teacher'])))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.user')]))
            ->build();
    }
}
