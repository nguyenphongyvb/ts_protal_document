<?php

namespace App\Repositories;

use App\Contracts\Repositories\BaseRepoContract;

abstract class BaseRepo implements BaseRepoContract{

    protected $model;

    public function __construct(){
        $this->setModel();
    }

    abstract public function getModel();

    protected function setModel(){
        $this->model = app()->make(
            $this->getModel()
        );
    }

    public function getAll(){
        return $this->model->all();
    }

    public function find($id){
        return $this->model->find($id);
    }

    public function create($attributes = []){
        return $this->model->create($attributes);
    }

    public function update($id, $attributes = []){
        $result = $this->model->find($id);

        if($result){
            $result->update($attributes);
            return $result;
        }

        return false;
    }

    public function delete($id){
        $result = $this->model->find($id);

        if($result){
            $result->delete();
            return true;
        }

        return false;
    }

}