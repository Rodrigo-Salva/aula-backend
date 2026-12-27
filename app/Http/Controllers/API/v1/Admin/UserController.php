<?php

namespace App\Http\Controllers\API\v1\Admin;

use App\Actions\v1\User\CreateUserAction;
use App\Actions\v1\User\LinkGuardianStudentsAction;
use App\Actions\v1\User\UpdateUserAction;
use App\DTOs\v1\User\CreateUserDto;
use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\DTOs\v1\User\UpdateUserDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\User\LinkGuardianStudentsRequest;
use App\Http\Requests\API\v1\User\StoreUserRequest;
use App\Http\Requests\API\v1\User\UpdateUserRequest;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(User::class, 'user');
    }

    public function index(Request $request)
    {
        $users = User::with(['students', 'teacher'])
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->query('role')))
            ->orderBy('name')->paginate($this->perPage($request, 25))->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load(['students', 'teacher']));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        return (new CreateUserAction(new User))->execute(CreateUserDto::fromRequest($request));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        return (new UpdateUserAction($user))->execute(UpdateUserDto::fromRequest($request));
    }

    public function students(LinkGuardianStudentsRequest $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        return (new LinkGuardianStudentsAction($user))->execute(LinkGuardianStudentsDto::fromRequest($request));
    }
}
