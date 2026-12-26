<?php
class ActivityLogModel extends Database {
    private const MAX_VALUES_LENGTH = 1048576;

    public function record($actorUserId, $actorRole, $action, $objectType, $objectId, $oldValues, $newValues, $ipAddress) {
        return $this->execute(
            'INSERT INTO activity_logs
                (actor_user_id, actor_role, action, object_type, object_id, old_values, new_values, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actorUserId,
                $actorRole,
                $action,
                $objectType,
                $objectId,
                $this->encodeValues($oldValues),
                $this->encodeValues($newValues),
                $ipAddress
            ]
        );
    }

    public function getAll($filters = [], $page = 1, $perPage = 25) {
        $where = ['1 = 1'];
        $params = [];
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = "(
                CAST(al.actor_user_id AS CHAR) LIKE ?
                OR COALESCE(u.fullname, '') LIKE ?
                OR COALESCE(u.email, '') LIKE ?
                OR al.actor_role LIKE ?
                OR al.action LIKE ?
                OR al.object_type LIKE ?
                OR al.object_id LIKE ?
                OR al.ip_address LIKE ?
                OR CAST(al.old_values AS CHAR) LIKE ?
                OR CAST(al.new_values AS CHAR) LIKE ?
            )";
            array_push($params, $term, $term, $term, $term, $term, $term, $term, $term, $term, $term);
        }

        $dateFrom = $filters['date_from'] ?? '';
        if ($dateFrom !== '') {
            $where[] = 'al.created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        $dateTo = $filters['date_to'] ?? '';
        if ($dateTo !== '') {
            $where[] = 'al.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $dateTo;
        }

        $from = ' FROM activity_logs al LEFT JOIN users u ON u.id = al.actor_user_id WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            'SELECT al.id, al.actor_user_id, al.actor_role, al.action, al.object_type, al.object_id,
                    al.old_values, al.new_values, al.ip_address, al.created_at,
                    u.fullname AS actor_name, u.email AS actor_email'
                . $from . ' ORDER BY al.created_at DESC, al.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    private function encodeValues($values) {
        if ($values === null) {
            return null;
        }
        if (!is_array($values)) {
            throw new InvalidArgumentException('Activity log values must be arrays or null.');
        }

        $safeValues = $this->removeSensitiveValues($values);
        $json = json_encode(
            $safeValues,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
        if (strlen($json) > self::MAX_VALUES_LENGTH) {
            throw new LengthException('Activity log values exceed the allowed size.');
        }
        return $json;
    }

    private function removeSensitiveValues(array $values) {
        $safeValues = [];
        foreach ($values as $key => $value) {
            if (is_string($key)
                && preg_match('/password|passwd|token|secret|(?:api|private)?[_-]?key|csrf|authorization|cookie|credential/i', $key)) {
                continue;
            }
            if (is_array($value)) {
                $value = $this->removeSensitiveValues($value);
            } elseif (!is_scalar($value) && $value !== null) {
                throw new InvalidArgumentException('Activity log values must contain only scalar data.');
            }
            $safeValues[$key] = $value;
        }
        return $safeValues;
    }
}
