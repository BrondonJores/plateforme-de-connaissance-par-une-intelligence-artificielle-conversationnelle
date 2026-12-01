<?php

namespace App\Contracts\Projects;

use App\Models\ResearchProject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProjectQueryServiceContract
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    public function findForDisplay(ResearchProject $project): ResearchProject;
}