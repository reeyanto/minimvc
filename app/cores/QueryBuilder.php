<?php
namespace MiniMvc\Cores;

use PDO;

class QueryBuilder {
    protected PDO $db;
    protected string $table;
    protected array $wheres = [];
    protected array $bindings = [];
    protected string $selects = '*';
    protected string $limit = '';
    protected string $offset = '';
    protected array $orFlags = [];
    protected string $groupBy = '';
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
        $this->orFlags[count($this->wheres) - 1] = false;
        $this->bindings[] = $value;
        return $this;
    }

    /** Kondisi mentah dengan binding manual: ->whereRaw('LOWER(col) LIKE ?', [$v]) */
    public function whereRaw(string $sql, array $params = []): self {
        $this->wheres[] = $sql;
        $this->orFlags[count($this->wheres) - 1] = false;
        $this->bindings = array_merge($this->bindings, $params);
        return $this;
    }

    /** Kondisi OR: digabung ke query dengan 'OR'. */
    public function orWhere(string $column, string $operator, $value): self {
        $this->wheres[] = "$column $operator ?";
        $this->orFlags[count($this->wheres) - 1] = true;
        $this->bindings[] = $value;
        return $this;
    }

    /** Kondisi OR mentah dengan binding manual. */
    public function orWhereRaw(string $sql, array $params = []): self {
        $this->wheres[] = $sql;
        $this->orFlags[count($this->wheres) - 1] = true;
        $this->bindings = array_merge($this->bindings, $params);
        return $this;
    }

    /** Kondisi IN (...): ->whereIn('id', [1, 2, 3]) */
    public function whereIn(string $column, array $values): self {
        if (empty($values)) {
            $this->wheres[] = '0 = 1';
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = "$column IN ($placeholders)";
        $this->orFlags[count($this->wheres) - 1] = false;
        $this->bindings = array_merge($this->bindings, array_values($values));
        return $this;
    }

    /** GROUP BY (untuk agregasi). */
    public function groupBy(string $columns): self {
        $this->groupBy = "GROUP BY $columns";
        return $this;
    }

    /** Hitung jumlah baris sesuai kondisi WHERE aktif. */
    public function count(string $column = '*'): int {
        $sql = "SELECT COUNT($column) AS aggregate FROM {$this->table}";
        if (!empty($this->wheres)) $sql .= " WHERE " . $this->buildWheres();
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->bindings);
        return (int) ($stmt->fetch()['aggregate'] ?? 0);
    }

    public function orderBy(string $column, string $direction = 'ASC'): self {
        $this->orderBy = "ORDER BY $column $direction";
        return $this;
    }

    public function limit(int $number): self {
        $this->limit = "LIMIT $number";
        return $this;
    }

    public function offset(int $number): self {
        $this->offset = $number > 0 ? "OFFSET $number" : '';
        return $this;
    }

    /**
     * Gabungkan kondisi WHERE — 'OR' hanya berlaku antara dua kondisi
     * berurutan yang ditandai (orWhere/orWhereRaw), sisanya 'AND'.
     */
    protected function buildWheres(): string {
        if (empty($this->wheres)) return '';
        $sql = '';
        $count = count($this->wheres);
        for ($i = 0; $i < $count; $i++) {
            if ($i === 0) {
                $sql = $this->wheres[$i];
            } else {
                // kondisi ke-$i diikat OR bila ditandai orWhere... ATAU
                // bila kondisi sebelumnya adalah bagian dari rantai OR yang sama.
                $connector = !empty($this->orFlags[$i]) ? 'OR' : 'AND';
                $sql .= " $connector " . $this->wheres[$i];
            }
        }
        return $sql;
    }

    public function get(): array {
        $sql = "SELECT {$this->selects} FROM {$this->table}";
        if (!empty($this->wheres)) $sql .= " WHERE " . $this->buildWheres();
        if ($this->groupBy) $sql .= " " . $this->groupBy;
        if ($this->orderBy) $sql .= " " . $this->orderBy;
        if ($this->limit) $sql .= " " . $this->limit;
        if ($this->offset) $sql .= " " . $this->offset;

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
        foreach (array_keys($data) as $col) $fields[] = "$col = ?";
        $sql = "UPDATE {$this->table} SET " . implode(", ", $fields);
        if (!empty($this->wheres)) $sql .= " WHERE " . $this->buildWheres();
        $values = array_merge(array_values($data), $this->bindings);
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(): bool {
        $sql = "DELETE FROM {$this->table}";
        if (!empty($this->wheres)) $sql .= " WHERE " . $this->buildWheres();
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($this->bindings);
    }
}
