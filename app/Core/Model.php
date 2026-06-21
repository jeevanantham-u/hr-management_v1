<?php

namespace App\Core;

use App\Core\Database;

abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = [];
    protected array $attributes = [];
    protected array $timestamps = ['created_at', 'updated_at'];

    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public static function all(): array
    {
        $instance = new static();
        $results = Database::select("SELECT * FROM {$instance->table}");

        return array_map(fn($row) => new static($row), $results);
    }

    public static function find($id): ?self
    {
        $instance = new static();
        $row = Database::selectOne(
            "SELECT * FROM {$instance->table} WHERE {$instance->primaryKey} = ?",
            [$id]
        );

        return $row ? new static($row) : null;
    }

    public static function where(string $column, $operator, $value = null): QueryBuilder
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $instance = new static();
        return new QueryBuilder($instance->table, $instance->primaryKey, static::class)
            ->where($column, $operator, $value);
    }

    public function save(): bool
    {
        if (isset($this->attributes[$this->primaryKey])) {
            return $this->update();
        }

        return $this->insert();
    }

    public function insert(): bool
    {
        $fillable = array_intersect_key(
            $this->attributes,
            array_flip($this->fillable)
        );

        if (in_array('created_at', $this->timestamps)) {
            $fillable['created_at'] = date('Y-m-d H:i:s');
        }

        $columns = implode(', ', array_keys($fillable));
        $placeholders = implode(', ', array_fill(0, count($fillable), '?'));

        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";

        $id = Database::insert($sql, array_values($fillable));

        if ($id) {
            $this->attributes[$this->primaryKey] = $id;
            return true;
        }

        return false;
    }

    public function update(): bool
    {
        if (!isset($this->attributes[$this->primaryKey])) {
            return false;
        }

        $fillable = array_intersect_key(
            $this->attributes,
            array_flip($this->fillable)
        );

        if (in_array('updated_at', $this->timestamps)) {
            $fillable['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = implode(', ', array_map(fn($col) => "$col = ?", array_keys($fillable)));

        $sql = "UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = ?";

        $values = array_merge(array_values($fillable), [$this->attributes[$this->primaryKey]]);

        return Database::update($sql, $values) > 0;
    }

    public function delete(): bool
    {
        if (!isset($this->attributes[$this->primaryKey])) {
            return false;
        }

        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";

        return Database::delete($sql, [$this->attributes[$this->primaryKey]]) > 0;
    }

    public function toArray(): array
    {
        return array_diff_key(
            $this->attributes,
            array_flip($this->hidden)
        );
    }

    public function __get($name)
    {
        return $this->attributes[$name] ?? null;
    }

    public function __set($name, $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function __isset($name): bool
    {
        return isset($this->attributes[$name]);
    }
}

class QueryBuilder
{
    private string $table;
    private string $primaryKey;
    private string $modelClass;
    private array $wheres = [];
    private array $bindings = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $orderBy = [];

    public function __construct(string $table, string $primaryKey = 'id', string $modelClass = 'App\\Core\\Model')
    {
        $this->table = $table;
        $this->primaryKey = $primaryKey;
        $this->modelClass = $modelClass;
    }

    public function where(string $column, $operator, $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = [$column, $operator];
        $this->bindings[] = $value;

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "$column $direction";
        return $this;
    }

    public function get(): array
    {
        $sql = $this->buildQuery();
        $results = Database::select($sql, $this->bindings);

        return array_map(
            fn($row) => new $this->modelClass($row),
            $results
        );
    }

    public function first(): ?object
    {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";

        if (!empty($this->wheres)) {
            $whereClause = implode(' AND ', array_map(
                fn($where) => "{$where[0]} {$where[1]} ?",
                $this->wheres
            ));
            $sql .= " WHERE $whereClause";
        }

        $result = Database::selectOne($sql, $this->bindings);
        return (int)($result['count'] ?? 0);
    }

    private function buildQuery(): string
    {
        $sql = "SELECT * FROM {$this->table}";

        if (!empty($this->wheres)) {
            $whereClause = implode(' AND ', array_map(
                fn($where) => "{$where[0]} {$where[1]} ?",
                $this->wheres
            ));
            $sql .= " WHERE $whereClause";
        }

        if (!empty($this->orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $this->orderBy);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }
}
