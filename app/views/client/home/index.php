<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="alert alert-success">
            <h4>Kết nối MVC & Laragon MySQL thành công!</h4>
            <p class="mb-0">Dữ liệu mẫu lấy trực tiếp từ bảng <strong>products</strong>:</p>
        </div>
        <div class="row">
            <?php foreach ($products as $item): ?>
                <div class="col-md-3 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-title"><?= htmlspecialchars($item['name']) ?></h6>
                            <p class="text-muted small mb-1">Chất liệu: <?= htmlspecialchars($item['material']) ?></p>
                            <p class="text-danger fw-bold mb-0"><?= number_format($item['sale_price'] ?? $item['price']) ?> đ</p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
