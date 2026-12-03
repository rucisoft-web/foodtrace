<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function companyId(): int
    {
        return (int) auth()->user()->company_id;
    }

    protected function warehouseId(): int
    {
        return (int) auth()->user()->warehouse_id;
    }

    /** Pastikan catatan milik perusahaan pengguna (multi-perusahaan). */
    protected function own($model)
    {
        abort_unless((int) $model->company_id === $this->companyId(), 404);

        return $model;
    }
}
