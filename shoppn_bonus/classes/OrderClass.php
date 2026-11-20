<?php

/*
 * Post-payment features: order history, order tracking and admin status updates.
 * Uses the existing orders / orderdetails / payment tables (no schema changes).
 */
class OrderClass extends Database
{
    /* The stages an order moves through. 'paid' is what checkout already saves. */
    public static function statuses()
    {
        return [
            'paid'       => 'Paid',
            'processing' => 'Processing',
            'shipped'    => 'Shipped',
            'delivered'  => 'Delivered',
        ];
    }

    private function orderSelect()
    {
        return "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status,
                       c.customer_name, c.customer_email,
                       COALESCE(
                           (SELECT p.amt FROM payment p WHERE p.order_id = o.order_id LIMIT 1),
                           (SELECT SUM(od.qty * pr.product_price)
                              FROM orderdetails od
                              INNER JOIN products pr ON pr.product_id = od.product_id
                              WHERE od.order_id = o.order_id)
                       ) AS total,
                       (SELECT COALESCE(SUM(od2.qty), 0) FROM orderdetails od2 WHERE od2.order_id = o.order_id) AS item_count
                FROM orders o
                INNER JOIN customer c ON c.customer_id = o.customer_id";
    }

    public function getOrdersByCustomer($customer_id)
    {
        $stmt = $this->conn->prepare($this->orderSelect() . " WHERE o.customer_id = ? ORDER BY o.order_id DESC");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllOrders()
    {
        $res = $this->conn->query($this->orderSelect() . " ORDER BY o.order_id DESC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function updateStatus($order_id, $status)
    {
        if (!array_key_exists($status, self::statuses())) {
            return false;
        }
        $stmt = $this->conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $status, $order_id);
        return $stmt->execute();
    }

    /* Items of one of the customer's own orders (for Buy again). */
    public function getReorderItems($order_id, $customer_id)
    {
        $stmt = $this->conn->prepare(
            "SELECT od.product_id, od.qty, p.product_title
             FROM orderdetails od
             INNER JOIN orders o ON o.order_id = od.order_id
             INNER JOIN products p ON p.product_id = od.product_id
             WHERE od.order_id = ? AND o.customer_id = ?"
        );
        $stmt->bind_param("ii", $order_id, $customer_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
