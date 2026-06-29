<?php
namespace App\Repositories;

use Illuminate\Database\Eloquent\Collection;

trait RepositoryTrait
{
  /**
   * 取得model全部資料
   * @return Collection
   */
  public function all()
  {
    return $this->model->all();
  }

  /**
   * 新增一筆資料
   * @param array $data 新增的資料
   * @return Collection
   */
  public function create(array $data): object
  {
    return $this->model->create($data);
  }

  /**
   * 顯示單筆資料
   * @param int $id 顯示資料的id
   * @return Collection|false
   */
  public function show($id)
  {
    return $this->model->findOrFail($id);
  }

  /**
   * 更新單筆資料
   * @param array $data 更新的資料內容
   * @param int $id 更新資料的id
   * @return Collection
   */
  public function update(array $data, $id)
  {
    $modal = self::show($id);
    return $modal->update($data);
  }

  /**
   * 刪除單筆資料
   * @param $model
   * @return int
   */
  public function DeleteBySelected($model): int
  {
    return $model->delete();
  }

  /**
   * 查詢 RouteCode 是否重複使用，只查詢 Id 回應
   * @param $system
   * @param $routeCode
   * @return mixed
   */
  public function CheckRouteCode($system, $routeCode): mixed
  {
    return $this->model->select('Id')->where('SystemName', $system)->where('RouteCode', $routeCode)->first();
  }

  /**
   * 使用 RouteCode 查詢資料
   * @param $system
   * @param $routeCode
   * @return mixed
   */
  public function GetAllByRouteCode($system, $routeCode): mixed
  {
    return $this->model->where('SystemName', $system)->where('RouteCode', $routeCode)->first();
  }

  /**
   * 取得 Route Code 為空的資料
   */
  public function GetEmptyRouteCode($systemName)
  {
    return $this->model->select('Id', 'RouteCode')->where('SystemName', $systemName)->get();
  }
}
