<?php

namespace App\Repositories\Contracts;

interface GenerateRuleSetRepositoryInterface
{
    public function getActive();
    public function getDefault();
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function find($id);
    public function getAll();
}
