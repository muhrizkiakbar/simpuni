<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Repository
{
    protected $model;

    protected $sortableColumns = [];

    public function filter(array $params, array $withRelationships = [], array $loadRelationships = [])
    {
        $query = clone $this->model;

        $this->applySorting($query, $params);

        // Eager load the relationships at the beginning of the query using `with()`
        if (!empty($withRelationships)) {
            $query->with($withRelationships);
        }

        foreach ($params as $key => $value) {
            $hasValue = !empty($value) || ($key === 'q' && $value === '0');
            if ($hasValue && method_exists($this, $method = 'filterBy' . ucfirst($key))) {
                $this->$method($query, $value);
            }
        }

        // If `loadRelationships` is provided, use `load()` to load the relationships after the query is executed
        if (!empty($loadRelationships)) {
            $query->get();  // Execute the query first
            $query->load($loadRelationships);  // Then load the relationships
        }

        return $query;
    }

    protected function applySorting($query, array $params): void
    {
        $model = $query->getModel();
        $sorting = Validator::make($params, [
            'sort_by' => ['nullable', 'string', Rule::in([
                $model->getKeyName(), 'created_at', 'updated_at', ...$this->sortableColumns,
            ])],
            'sort_direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ])->validate();

        if (empty($sorting['sort_by'])) {
            return;
        }

        $column = $sorting['sort_by'];
        $direction = ($sorting['sort_direction'] ?? null) ?: 'asc';
        $query->orderBy($model->qualifyColumn($column), $direction);

        // A unique tie-breaker prevents duplicate values from being skipped by cursor pagination.
        if ($column !== $model->getKeyName()) {
            $query->orderBy($model->getQualifiedKeyName(), $direction);
        }
    }
}
