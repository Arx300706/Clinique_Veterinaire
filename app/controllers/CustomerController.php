<?php

namespace app\controllers;

use app\models\CustomerModel;
use flight\Engine;

class CustomerController
{
    public function __construct(private Engine $app) {}

    public function index(): void
    {
        $model = new CustomerModel($this->app->db());
        $customers = $model->getAll();

        $this->app->render('customers/liste', [
            'customers' => $customers,
        ]);
    }

    public function getAll(): void
    {
        $model = new CustomerModel($this->app->db());
        $customers = $model->getAll();

        $this->app->json([
            'status' => 'ok',
            'data' => $customers,
        ]);
    }
}