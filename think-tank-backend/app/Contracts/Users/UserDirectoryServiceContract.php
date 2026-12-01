<?php

namespace App\Contracts\Users;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserDirectoryServiceContract
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function paginatePublicExperts(array $filters, int $perPage = 12): LengthAwarePaginator;

    public function publicExpertFilters(): array;

    public function loadForDisplay(User $user): User;

    public function loadPublicExpert(User $user): User;

    public function isPublicExpert(User $user): bool;

    public function statsFor(User $user): array;
}
