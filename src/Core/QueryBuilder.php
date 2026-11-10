<?php
namespace MiniMvc\Core;

use PDO;

class QueryBuilder {
    protected PDO $db;
    protected string $table;
    protected array $wheres = [];
    protected array $bindings = [];
    protected string $selects = '*';
    protected string $limit = '';
    protected string $orderBy = '';

    public function __construct(PDO $db, string $table) {
        $this->db = $db;
        $this->table = $table;
    }

    public function select(string $columns = '*'): self {
        $this->selects = $columns;
        return $this;
    }

    public function where(string $column, string $operator, $value): self {
        $this->wheres[] = "$column $operator ?";
        $this->bindings[] = $value;
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self {
        $this->orderBy = "ORDER BY $column $direction";
        return $this;
    }

    public function limit(int $number): self {
        $this->limit = "LIMIT $number";
        return $this;
    }

    public function get(): array {
        $sql = "SELECT {$this->selects} FROM {$this->table}";
        if (!empty($this->wheres)) {
            $sql .= " WHERE " . implode(" AND ", $this->wheres);
        }
        if ($this->orderBy) {
            $sql .= " " . $this->orderBy;
        }
        if ($this->limit) {
            $sql .= " " . $this->limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->bindings);
        return $stmt->fetchAll();
    }

    public function first(): ?array {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function insert(array $data): int {
        $columns = implode(", ", array_keys($data));
        $placeholders = implode(", ", array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $fields = [];
        foreach (array_keys($data) as $column) {
            $fields[] = "$column = ?";
        }
        $fieldsStr = implode(", ", $fields);
        
        $sql = "UPDATE {$this->table} SET $fieldsStr";
        if (!empty($this->wheres)) {
            $sql .= " WHERE " . implode(" AND ", $this->wheres);
        }

        $values = array_merge(array_values($data), $this->bindings);
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(): bool {
        $sql = "DELETE FROM {$this->table}";
        if (!empty($this->wheres)) {
            $sql .= " WHERE " . implode(" AND ", $this->wheres);
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($this->bindings);
    }
}