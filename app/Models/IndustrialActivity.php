<?php
namespace App\Models;

use App\Helpers\Database;

class IndustrialActivity
{
    public static function find(int $id): ?array
    {
        return Database::fetch("SELECT * FROM industrial_activities WHERE id = ?", [$id]);
    }

    public static function findByCode(string $code): ?array
    {
        return Database::fetch("SELECT * FROM industrial_activities WHERE code = ?", [$code]);
    }

    public static function all(): array
    {
        return Database::fetchAll("SELECT * FROM industrial_activities ORDER BY sort_order, name_fr");
    }

    public static function allActive(): array
    {
        return Database::fetchAll("SELECT * FROM industrial_activities WHERE is_active = 1 ORDER BY sort_order, name_fr");
    }

    public static function getActiveGroupedByFamily(): array
    {
        $rows = self::allActive();
        $grouped = [];
        foreach ($rows as $row) {
            $family = $row['family'];
            if (!isset($grouped[$family])) {
                $grouped[$family] = [];
            }
            $grouped[$family][] = $row;
        }
        return $grouped;
    }

    public static function getFamilies(): array
    {
        $rows = Database::fetchAll("SELECT DISTINCT family FROM industrial_activities WHERE is_active = 1 ORDER BY family");
        return array_column($rows, 'family');
    }

    public static function create(array $data): int
    {
        return Database::insert(
            "INSERT INTO industrial_activities (code, family, name_fr, name_en, name_es, name_ar, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['code'] ?? '',
                $data['family'] ?? '',
                $data['name_fr'] ?? '',
                $data['name_en'] ?? '',
                $data['name_es'] ?? '',
                $data['name_ar'] ?? '',
                $data['is_active'] ?? 1,
                $data['sort_order'] ?? 0,
            ]
        );
    }

    public static function update(int $id, array $data): int
    {
        $sets = []; $params = [];
        $allowed = ['code', 'family', 'name_fr', 'name_en', 'name_es', 'name_ar', 'is_active', 'sort_order'];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $sets[] = "{$key} = ?";
                $params[] = $data[$key];
            }
        }
        if (empty($sets)) return 0;
        $params[] = $id;
        return Database::execute("UPDATE industrial_activities SET " . implode(', ', $sets) . " WHERE id = ?", $params);
    }

    public static function delete(int $id): int
    {
        return Database::execute("DELETE FROM industrial_activities WHERE id = ?", [$id]);
    }

    public static function count(): int
    {
        return (int)Database::fetch("SELECT COUNT(*) as count FROM industrial_activities")['count'];
    }

    public static function countQuestions(int $activityId): int
    {
        return (int)Database::fetch(
            "SELECT COUNT(*) as count FROM questions WHERE (activity_id = ? OR activity_type = (SELECT code FROM industrial_activities WHERE id = ?))",
            [$activityId, $activityId]
        )['count'];
    }

    /**
     * Returns the localized name for the given activity row and language code.
     */
    public static function localizedLabel(array $activity, string $lang): string
    {
        $field = 'name_' . $lang;
        if (!empty($activity[$field])) {
            return $activity[$field];
        }
        return $activity['name_fr'] ?? ($activity['name_en'] ?? ($activity['code'] ?? ''));
    }

    // ---- Secondary activities for a user ----

    public static function getSecondaryForUser(int $userId): array
    {
        return Database::fetchAll(
            "SELECT usa.id as link_id, ia.* FROM user_secondary_activities usa
             JOIN industrial_activities ia ON usa.activity_id = ia.id
             WHERE usa.user_id = ? AND ia.is_active = 1
             ORDER BY usa.sort_order, ia.sort_order",
            [$userId]
        );
    }

    public static function setSecondaryForUser(int $userId, array $activityIds): void
    {
        Database::execute("DELETE FROM user_secondary_activities WHERE user_id = ?", [$userId]);
        $order = 0;
        foreach ($activityIds as $aid) {
            $aid = (int)$aid;
            if ($aid > 0) {
                Database::execute(
                    "INSERT IGNORE INTO user_secondary_activities (user_id, activity_id, sort_order) VALUES (?, ?, ?)",
                    [$userId, $aid, $order]
                );
                $order++;
            }
        }
    }
}
