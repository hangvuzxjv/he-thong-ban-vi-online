<?php
class Database {
    protected $conn;

    public function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $e) {
            die("Lỗi kết nối CSDL: " . $e->getMessage());
        }
    }

    public function queryAll($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function queryOne($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function paginate($sql, $countSql, $params, $page, $perPage) {
        $count = $this->queryOne($countSql, $params);
        $totalResults = (int)($count['total'] ?? 0);
        $perPage = max(1, (int)$perPage);
        $totalPages = max(1, (int)ceil($totalResults / $perPage));
        $currentPage = min(max(1, (int)$page), $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        return [
            'items' => $this->queryAll(
                $sql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
                $params
            ),
            'pagination' => [
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_results' => $totalResults,
                'per_page' => $perPage
            ]
        ];
    }

    public function execute($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
}