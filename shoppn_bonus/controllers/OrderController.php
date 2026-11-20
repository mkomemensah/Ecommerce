<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';

class OrderController
{
    private $orders;

    public function __construct()
    {
        $this->orders = new OrderClass();
    }

    public function getOrdersByCustomer($customer_id)
    {
        return $this->orders->getOrdersByCustomer($customer_id);
    }

    public function getAllOrders()
    {
        return $this->orders->getAllOrders();
    }

    public function updateStatus($order_id, $status)
    {
        return $this->orders->updateStatus($order_id, $status);
    }

    public function getReorderItems($order_id, $customer_id)
    {
        return $this->orders->getReorderItems($order_id, $customer_id);
    }
}
