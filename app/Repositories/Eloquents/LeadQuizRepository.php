<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\LeadQuizResource;
use App\Models\LeadQuiz;
use App\Repositories\Contracts\LeadQuizRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class LeadQuizRepository extends BaseRepository implements LeadQuizRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(LeadQuiz $model)
    {
        parent::__construct($model, LeadQuizResource::class);
    }

    /**
     * Get search callback for LeadQuiz model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('question', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}