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

    public function show(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->renderCustomerNotFound();
            return;
        }

        $model = new CustomerModel($this->app->db());
        $customer = $model->getById((int) $id);

        if ($customer === null) {
            $this->renderCustomerNotFound();
            return;
        }

        $this->app->render('customers/detail', [
            'customer' => $customer,
            'orders' => $model->getOrdersByCustomerId((int) $id),
        ]);
    }

    private function renderCustomerNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('customers/detail', [
            'customer' => null,
            'orders' => [],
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