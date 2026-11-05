<?php

namespace App\Actions\User;

use App\DTOs\User\CreateUserDto;
use App\DTOs\User\LinkGuardianStudentsDto;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateUserAction
{
    public function __construct(private LinkGuardianStudentsAction $link) {}

    public function execute(CreateUserDto $dto): User
    {
        return DB::transaction(function () use ($dto) {
            $user = User::create($dto->attributes());
            if ($user->role === 'apoderado') {
                $this->link->execute($user, new LinkGuardianStudentsDto($dto->studentIds));
            }

            return $user;
        });
    }
}
