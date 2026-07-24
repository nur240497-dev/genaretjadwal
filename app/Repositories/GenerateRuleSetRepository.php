<?php

namespace App\Repositories;

use App\Models\GenerateRuleSet;
use App\Repositories\Contracts\GenerateRuleSetRepositoryInterface;

class GenerateRuleSetRepository implements GenerateRuleSetRepositoryInterface
{
    protected $model;

    public function __construct(GenerateRuleSet $model)
    {
        $this->model = $model;
    }

    public function getActive()
    {
        return $this->model->where('is_active', true)->first() ?? $this->getDefault();
    }

    public function getDefault()
    {
        return GenerateRuleSet::getDefault();
    }

    public function create(array $data)
    {
        // Jika data punya is_active = true, set yang lain false
        if (isset($data['is_active']) && $data['is_active']) {
            $this->model->where('is_active', true)->update(['is_active' => false]);
        }

        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $ruleset = $this->model->find($id);
        if (!$ruleset) {
            return null;
        }

        // Jika data punya is_active = true, set yang lain false
        if (isset($data['is_active']) && $data['is_active']) {
            $this->model->where('is_active', true)->where('id', '!=', $id)->update(['is_active' => false]);
        }

        $ruleset->update($data);
        return $ruleset;
    }

    public function delete($id)
    {
        $ruleset = $this->model->find($id);
        if ($ruleset) {
            return $ruleset->delete();
        }
        return false;
    }

    public function find($id)
    {
        return $this->model->find($id);
    }

    public function getAll()
    {
        return $this->model->orderBy('is_active', 'desc')->orderBy('created_at', 'desc')->get();
    }
}
