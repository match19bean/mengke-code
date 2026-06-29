<?php

namespace App\Repositories;

interface RepositoryInterface
{
  public function all();

  public function list($query);

  public function create(array $data);

  public function show($id);

  public function update(array $data, $id);

  public function delete($id);

}
