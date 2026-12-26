<?php
class BannerModel extends Database {
    public function getAllAdmin($page = 1, $perPage = 15) {
        $from = ' FROM banners';
        return $this->paginate(
            'SELECT id, title, image_filename, is_active, sort_order' . $from . ' ORDER BY sort_order ASC, id ASC',
            'SELECT COUNT(*) AS total' . $from,
            [],
            $page,
            $perPage
        );
    }

    public function getActive() {
        return $this->queryAll(
            'SELECT id, title, image_filename FROM banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
    }

    public function getById($id) {
        return $this->queryOne(
            'SELECT id, title, image_filename, is_active, sort_order FROM banners WHERE id = ?',
            [$id]
        );
    }

    public function create($data) {
        $nextOrder = $this->queryOne('SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_order FROM banners');
        $this->execute(
            'INSERT INTO banners (title, image_filename, is_active, sort_order) VALUES (?, ?, ?, ?)',
            [
                $data['title'],
                $data['image_filename'],
                $data['is_active'],
                (int)$nextOrder['next_order']
            ]
        );
        return $this->lastInsertId();
    }

    public function update($id, $data) {
        return $this->execute(
            'UPDATE banners SET title = ?, image_filename = ?, is_active = ? WHERE id = ?',
            [
                $data['title'],
                $data['image_filename'],
                $data['is_active'],
                $id
            ]
        );
    }

    public function delete($id) {
        return $this->execute('DELETE FROM banners WHERE id = ?', [$id]);
    }

    public function toggleStatus($id) {
        return $this->execute(
            'UPDATE banners SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?',
            [$id]
        );
    }

    public function move($id, $direction) {
        $banner = $this->getById($id);
        if (!$banner || !in_array($direction, ['up', 'down'], true)) {
            return false;
        }

        if ($direction === 'up') {
            $neighbor = $this->queryOne(
                'SELECT id, sort_order FROM banners
                 WHERE sort_order < ? OR (sort_order = ? AND id < ?)
                 ORDER BY sort_order DESC, id DESC LIMIT 1',
                [$banner['sort_order'], $banner['sort_order'], $banner['id']]
            );
        } else {
            $neighbor = $this->queryOne(
                'SELECT id, sort_order FROM banners
                 WHERE sort_order > ? OR (sort_order = ? AND id > ?)
                 ORDER BY sort_order ASC, id ASC LIMIT 1',
                [$banner['sort_order'], $banner['sort_order'], $banner['id']]
            );
        }

        if (!$neighbor) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            $this->execute(
                'UPDATE banners
                 SET sort_order = CASE id WHEN ? THEN ? WHEN ? THEN ? END
                 WHERE id IN (?, ?)',
                [
                    $banner['id'],
                    $neighbor['sort_order'],
                    $neighbor['id'],
                    $banner['sort_order'],
                    $banner['id'],
                    $neighbor['id']
                ]
            );
            $this->conn->commit();
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $error;
        }

        return true;
    }
}
