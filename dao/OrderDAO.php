<?php
declare(strict_types=1);

class OrderDAO
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Places an order inside one transaction: locks the cart products,
     * re-checks stock, snapshots items, and decrements stock atomically.
     *
     * @param array<int, int> $cart product id => quantity
     */
    public function createWithItems(int $userId, string $shippingAddress, string $paymentMethod, array $cart): int
    {
        $productIds = array_values(array_filter(array_map('intval', array_keys($cart))));
        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));

        try {
            $this->db->beginTransaction();

            $lockedStatement = $this->db->prepare(
                'SELECT id, name, price, stock
                 FROM products
                 WHERE id IN (' . $placeholders . ')
                 ORDER BY id
                 FOR UPDATE'
            );
            $lockedStatement->execute($productIds);
            $lockedProducts = [];

            foreach ($lockedStatement->fetchAll() as $lockedProduct) {
                $lockedProducts[(int) $lockedProduct['id']] = $lockedProduct;
            }

            if (count($lockedProducts) !== count($cart)) {
                throw new RuntimeException('A product in this cart is no longer available.');
            }

            foreach ($cart as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = (int) $quantity;

                if (!isset($lockedProducts[$productId]) || $quantity < 1 || $quantity > (int) $lockedProducts[$productId]['stock']) {
                    throw new RuntimeException('Stock changed while you were checking out.');
                }
            }

            $orderStatement = $this->db->prepare(
                'INSERT INTO orders (user_id, shipping_address, payment_method, status)
                 VALUES (:user_id, :shipping_address, :payment_method, :status)'
            );
            $orderStatement->execute([
                'user_id' => $userId,
                'shipping_address' => $shippingAddress,
                'payment_method' => $paymentMethod,
                'status' => 'Pending',
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $stockStatement = $this->db->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            $itemStatement = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
                 VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price)'
            );

            foreach ($cart as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = (int) $quantity;
                $product = $lockedProducts[$productId];
                $stockStatement->execute([$quantity, $productId]);
                $itemStatement->execute([
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'quantity' => $quantity,
                    'unit_price' => $product['price'],
                ]);
            }

            $this->db->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function byUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT o.id, o.shipping_address, o.payment_method, o.status, o.created_at,
                    oi.product_name, oi.quantity, oi.unit_price
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = :user_id
             ORDER BY o.created_at DESC, o.id DESC, oi.id'
        );
        $statement->execute(['user_id' => $userId]);

        return $this->groupOrders($statement->fetchAll(), false);
    }

    public function allWithItems(): array
    {
        $statement = $this->db->prepare(
            'SELECT o.id, o.user_id, o.shipping_address, o.payment_method, o.status, o.created_at,
                    u.full_name, u.email,
                    oi.id AS item_id, oi.product_name, oi.quantity, oi.unit_price
             FROM orders o
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_items oi ON oi.order_id = o.id
             ORDER BY o.created_at DESC, o.id DESC, oi.id'
        );
        $statement->execute();

        return $this->groupOrders($statement->fetchAll(), true);
    }

    public function setStatus(int $orderId, string $newStatus): void
    {
        try {
            $this->db->beginTransaction();

            $lockStatement = $this->db->prepare('SELECT status FROM orders WHERE id = :order_id FOR UPDATE');
            $lockStatement->execute(['order_id' => $orderId]);
            $oldStatus = $lockStatement->fetchColumn();

            if ($oldStatus === false) {
                throw new RuntimeException('That order could not be found.');
            }

            if ($oldStatus !== $newStatus && $newStatus === 'Cancelled') {
                $itemStatement = $this->db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
                $itemStatement->execute(['order_id' => $orderId]);
                $restoreStatement = $this->db->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :product_id');

                foreach ($itemStatement->fetchAll() as $item) {
                    $restoreStatement->execute([
                        'quantity' => (int) $item['quantity'],
                        'product_id' => (int) $item['product_id'],
                    ]);
                }
            } elseif ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
                $itemStatement = $this->db->prepare(
                    'SELECT p.id AS product_id, p.stock, oi.quantity
                     FROM order_items oi
                     JOIN products p ON p.id = oi.product_id
                     WHERE oi.order_id = :order_id
                     ORDER BY p.id
                     FOR UPDATE'
                );
                $itemStatement->execute(['order_id' => $orderId]);
                $items = $itemStatement->fetchAll();

                foreach ($items as $item) {
                    if ((int) $item['stock'] < (int) $item['quantity']) {
                        throw new RuntimeException('Not enough stock is available to reopen this order.');
                    }
                }

                $decreaseStatement = $this->db->prepare('UPDATE products SET stock = stock - :quantity WHERE id = :product_id');
                foreach ($items as $item) {
                    $decreaseStatement->execute([
                        'quantity' => (int) $item['quantity'],
                        'product_id' => (int) $item['product_id'],
                    ]);
                }
            }

            $updateStatement = $this->db->prepare('UPDATE orders SET status = :status WHERE id = :order_id');
            $updateStatement->execute(['status' => $newStatus, 'order_id' => $orderId]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function revenue(): float
    {
        $statement = $this->db->prepare(
            "SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
             FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             WHERE o.status <> 'Cancelled'"
        );
        $statement->execute();

        return (float) $statement->fetchColumn();
    }

    public function countOrders(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM orders');
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function recent(int $limit = 8): array
    {
        $statement = $this->db->prepare(
            'SELECT o.id, o.created_at, o.status, o.payment_method, u.full_name,
                    COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS order_total
             FROM orders o
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_items oi ON oi.order_id = o.id
             GROUP BY o.id, o.created_at, o.status, o.payment_method, u.full_name
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function groupOrders(array $rows, bool $withCustomer): array
    {
        $orders = [];

        foreach ($rows as $row) {
            $orderId = (int) $row['id'];
            if (!isset($orders[$orderId])) {
                $order = [
                    'id' => $orderId,
                    'payment_method' => $row['payment_method'],
                    'status' => $row['status'],
                    'created_at' => $row['created_at'],
                    'items' => [],
                    'total' => 0.0,
                ];

                if ($withCustomer) {
                    $order['user_id'] = (int) $row['user_id'];
                    $order['shipping_address'] = $row['shipping_address'];
                    $order['full_name'] = $row['full_name'];
                    $order['email'] = $row['email'];
                }

                $orders[$orderId] = $order;
            }

            $itemKey = $withCustomer ? 'item_id' : 'product_name';
            if ($row[$itemKey] !== null) {
                if ($withCustomer) {
                    $orders[$orderId]['items'][] = [
                        'name' => $row['product_name'],
                        'quantity' => (int) $row['quantity'],
                        'unit_price' => (float) $row['unit_price'],
                    ];
                } else {
                    $orders[$orderId]['items'][] = $row['product_name'] . ' × ' . (int) $row['quantity'];
                }
                $orders[$orderId]['total'] += (float) $row['unit_price'] * (int) $row['quantity'];
            }
        }

        return $orders;
    }
}
