<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;

abstract class Repository extends BaseRepository
{
    public function boot()
    {
        parent::boot();

        $this->pushCriteria(app('Prettus\Repository\Criteria\RequestCriteria'));
    }

    public function getFieldsSearchable()
    {
        // 提取基本模型
        $baseModel = $this->getModel();

        // 如果模型是查詢構建器實例，我們將從中提取基本模型
        if ($this->getModel() instanceof \Illuminate\Database\Eloquent\Builder) {
            $baseModel = $this->getModel()->getModel();
        }

        // 如果模型不是 Eloquent 模型，我們將返回空數組
        if (!$baseModel instanceof \Illuminate\Database\Eloquent\Model) return array_merge($this->fieldSearchable);

        // 我們將從模型中提取可搜索的字段
        $columns = \Illuminate\Support\Facades\DB::connection($baseModel->getConnectionName())
            ->getSchemaBuilder()
            ->getColumnListing($baseModel->getTable());

        return array_merge($this->fieldSearchable, $columns);
    }

    public function firstOrNew(array $attributes = [], array $values = [])
    {
        $this->applyCriteria();
        $this->applyScope();

        $temporarySkipPresenter = $this->skipPresenter;
        $this->skipPresenter(true);

        $model = $this->model->firstOrNew($attributes, $values);
        $this->skipPresenter($temporarySkipPresenter);

        $this->resetModel();

        return $this->parserResult($model);
    }

    public function firstOrCreate(array $attributes = [], array $values = [])
    {
        $this->applyCriteria();
        $this->applyScope();

        $temporarySkipPresenter = $this->skipPresenter;
        $this->skipPresenter(true);

        $model = $this->model->firstOrCreate($attributes, $values);
        $this->skipPresenter($temporarySkipPresenter);

        $this->resetModel();

        return $this->parserResult($model);
    }

    public function findOneByField($field, $value = null, $columns = ['*'])
    {
        $model = $this->findByField($field, $value, $columns = ['*']);

        return $model->first();
    }

    public function findOneWhere(array $where, $columns = ['*'])
    {
        $model = $this->findWhere($where, $columns);

        return $model->first();
    }

    public function find($id, $columns = ['*'])
    {
        $this->applyCriteria();
        $this->applyScope();
        $model = $this->model->find($id, $columns);
        $this->resetModel();

        return $this->parserResult($model);
    }

    public function findOrFail($id, $columns = ['*'])
    {
        $this->applyCriteria();
        $this->applyScope();
        $model = $this->model->findOrFail($id, $columns);
        $this->resetModel();

        return $this->parserResult($model);
    }

    public function proccesRelationWithRequest(\Illuminate\Database\Eloquent\Relations\Relation $relation, array $items)
    {
        $relation->getResults()->each(function ($model) use ($items) {
            foreach ($items as $item) {
                if ($model->id === ($item['id'] ?? null)) {
                    $model->fill(($item))->save();
                    return;
                }
            }

            return $model->delete();
        });

        foreach ($items as $item) {
            if (!isset($item['id'])) {
                $relation->create(($item));
            }
        };
    }
}
