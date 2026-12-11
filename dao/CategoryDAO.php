<?php
declare(strict_types=1);

class CategoryDAO
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        $statement = $this->db->prepare('SELECT id, name, slug FROM categories ORDER BY id');
        $statement->execute();

        return $statement->fetchAll();
    }

    public function allForSelect(): array
    {
        $statement = $this->db->prepare('SELECT id, name FROM categories ORDER BY name');
        $statement->execute();

        return $statement->fetchAll();
    }

    public function exists(int $categoryId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM categories WHERE id = :category_id');
        $statement->execute(['category_id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }
}
