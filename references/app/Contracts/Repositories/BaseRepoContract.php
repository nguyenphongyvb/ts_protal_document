<?php

namespace App\Contracts\Repositories;

interface BaseRepoContract {

    /**
     * get all
     * @return mixed
     */
    public function getAll();

    /**
     * get one
     * @param int $id
     * @return mixed
     */
    public function find($id);

    /**
     * create new
     * @param array $attributes
     * @return mixed
     */
    public function create($attributes);

    /**
     * update
     * @param int $id
     * @param array $attributes
     * @return mixed
     */
    public function update($id, $attributes);

    /**
     * delete
     * @param int $id
     * @return mixed
     */
    public function delete($id);
    
}

