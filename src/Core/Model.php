<?php
namespace MiniMvc\Core;

use PDO;

abstract class Model {
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    
    public static function getTable(): string {
        if (static::$table !== '') {
            return static::$table;
        }
        $class = basename(str_replace('\\', '/', static::class));
        return strtolower($class) . 's';
    }

    public static function query(): QueryBuilder {
        $db = Database::getInstance();
        return new QueryBuilder($db, static::getTable());
    }

    public static function all(): array {
        return static::query()->get();
    }

    public static function find($id): ?array {
        return static::query()->where(static::$primaryKey, '=', $id)->first();
    }

    public static function create(array $data): int {
        return static::query()->insert($data);
    }

    public static function updateRecord($id, array $data): bool {
        return static::query()->where(static::$primaryKey, '=', $id)->update($data);
    }

    public static function destroy($id): bool {
        return static::query()->where(static::$primaryKey, '=', $id)->delete();
    }

    // Relations
    public static function hasOne(string $relatedModel, string $foreignKey, string $localKey = 'id'): ?array {
        // Implementation stub for relation query
        return null;
    }

    public static function hasMany(string $relatedModel, string $foreignKey, string $localKey = 'id'): array {
        return [];
    }

    public static function belongsTo(string $relatedModel, string $foreignKey, string $ownerKey = 'id', $localValue = null): ?array {
        if (!$localValue) return null;
        return $relatedModel::find($localValue);
    }
}