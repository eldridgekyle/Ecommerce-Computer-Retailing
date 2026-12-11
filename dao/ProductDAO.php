<?php
declare(strict_types=1);

class ProductDAO
{
    public function __construct(private PDO $db)
    {
    }

    public function search(int $categoryId = 0, string $searchTerm = ''): array
    {
        $sql = 'SELECT p.id, p.name, p.brand, p.description, p.price, p.stock, p.image_path, c.name AS category_name
                FROM products p
                JOIN categories c ON c.id = p.category_id';
        $conditions = [];
        $parameters = [];

        if ($categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        if ($searchTerm !== '') {
            $conditions[] = '(p.name LIKE :search_name OR p.brand LIKE :search_brand OR p.description LIKE :search_description)';
            $searchPattern = '%' . $searchTerm . '%';
            $parameters['search_name'] = $searchPattern;
            $parameters['search_brand'] = $searchPattern;
            $parameters['search_description'] = $searchPattern;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function find(int $productId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = :product_id'
        );
        $statement->execute(['product_id' => $productId]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    public function byIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
        $statement = $this->db->prepare(
            'SELECT id, name, brand, price, stock, image_path
             FROM products
             WHERE id IN (' . $placeholders . ')
             ORDER BY name'
        );
        $statement->execute($productIds);

        return $statement->fetchAll();
    }

    public function stockOf(int $productId): ?int
    {
        $statement = $this->db->prepare('SELECT stock FROM products WHERE id = :product_id');
        $statement->execute(['product_id' => $productId]);
        $stock = $statement->fetchColumn();

        return $stock === false ? null : (int) $stock;
    }

    public function byUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.name, p.brand, p.price, p.stock, p.status, p.image_path, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.user_id = :user_id
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function findOwnedById(int $productId, int $userId): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM products WHERE id = :product_id AND user_id = :user_id');
        $statement->execute(['product_id' => $productId, 'user_id' => $userId]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    public function imagePathOf(int $productId): ?string
    {
        $statement = $this->db->prepare('SELECT image_path FROM products WHERE id = :product_id');
        $statement->execute(['product_id' => $productId]);
        $imagePath = $statement->fetchColumn();

        return $imagePath === false || $imagePath === null ? null : (string) $imagePath;
    }

    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO products (user_id, category_id, name, brand, description, specifications, price, stock, status, image_path)
             VALUES (:user_id, :category_id, :name, :brand, :description, :specifications, :price, :stock, :status, :image_path)'
        );
        $statement->execute([
            'user_id' => $data['user_id'],
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'brand' => $data['brand'],
            'description' => $data['description'],
            'specifications' => $data['specifications'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'status' => $data['status'] ?? 'Available',
            'image_path' => $data['image_path'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $productId, array $data): int
    {
        $statement = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, brand = :brand,
                 description = :description, specifications = :specifications,
                 price = :price, stock = :stock, status = :status, image_path = :image_path
             WHERE id = :product_id'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'brand' => $data['brand'],
            'description' => $data['description'],
            'specifications' => $data['specifications'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'status' => $data['status'] ?? 'Available',
            'image_path' => $data['image_path'] ?? null,
            'product_id' => $productId,
        ]);

        return $statement->rowCount();
    }

    public function updateOwned(int $productId, int $userId, array $data): int
    {
        $statement = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, brand = :brand,
                 description = :description, specifications = :specifications,
                 price = :price, stock = :stock, status = :status, image_path = :image_path
             WHERE id = :product_id AND user_id = :user_id'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'brand' => $data['brand'],
            'description' => $data['description'],
            'specifications' => $data['specifications'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'status' => $data['status'] ?? 'Available',
            'image_path' => $data['image_path'] ?? null,
            'product_id' => $productId,
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }

    public function delete(int $productId): int
    {
        $statement = $this->db->prepare('DELETE FROM products WHERE id = :product_id');
        $statement->execute(['product_id' => $productId]);

        return $statement->rowCount();
    }

    public function deleteOwned(int $productId, int $userId): int
    {
        $statement = $this->db->prepare('DELETE FROM products WHERE id = :product_id AND user_id = :user_id');
        $statement->execute(['product_id' => $productId, 'user_id' => $userId]);

        return $statement->rowCount();
    }

    public function allForAdmin(): array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.name, p.brand, p.price, p.stock, p.status, p.image_path, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             ORDER BY p.name'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function lowStockCount(int $limit = 5): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM products WHERE stock <= :stock_limit');
        $statement->execute(['stock_limit' => $limit]);

        return (int) $statement->fetchColumn();
    }
}
