-- Run this AFTER importing migrated data: it (re)creates the sales view that every analytics page reads.
CREATE OR REPLACE VIEW pookies_v_sales_lines AS
SELECT o.id AS order_id, o.user_id, o.is_demo,
       COALESCE(o.paid_at, o.placed_at) AS sold_at,
       DATE(COALESCE(o.paid_at, o.placed_at)) AS sold_date,
       oi.product_id, oi.quantity AS units, oi.line_total AS revenue,
       'standalone' AS source, NULL AS custom_box_id
FROM pookies_order_items oi
JOIN pookies_orders o ON o.id = oi.order_id
WHERE oi.item_type = 'product' AND oi.product_id IS NOT NULL
  AND o.payment_status = 'paid' AND o.status <> 'cancelled'
UNION ALL
SELECT o.id, o.user_id, o.is_demo,
       COALESCE(o.paid_at, o.placed_at),
       DATE(COALESCE(o.paid_at, o.placed_at)),
       cbi.product_id, 1, ROUND(oi.line_total / cb.box_quantity, 2),
       'custom_box', cb.id
FROM pookies_order_items oi
JOIN pookies_orders o ON o.id = oi.order_id
JOIN pookies_custom_boxes cb ON cb.id = oi.custom_box_id
JOIN pookies_custom_box_items cbi ON cbi.custom_box_id = cb.id
WHERE oi.item_type = 'custom_box'
  AND o.payment_status = 'paid' AND o.status <> 'cancelled';
