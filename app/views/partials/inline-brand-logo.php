<?php
if (!isset($inlineBrandLogoSvg)) {
    $logoPath = PUBLIC_ROOT . '/assets/logo/logo-a-vi-khau-chi.svg';
    if (!is_file($logoPath)) {
        throw new RuntimeException('Không tìm thấy logo TV Store.');
    }

    $logoSvg = file_get_contents($logoPath);
    if ($logoSvg === false) {
        throw new RuntimeException('Không thể đọc logo TV Store.');
    }

    $logoSvg = preg_replace('~<metadata\b[^>]*>.*?</metadata>~s', '', $logoSvg);
    if ($logoSvg === null) {
        throw new RuntimeException('Không thể xử lý logo TV Store.');
    }

    $logoSvg = preg_replace('~\s+role="img"~', '', $logoSvg, 1);
    if ($logoSvg === null) {
        throw new RuntimeException('Không thể cập nhật thuộc tính trợ năng của logo TV Store.');
    }

    $logoSvg = preg_replace('~\s+aria-label="TV Store"~', '', $logoSvg, 1);
    if ($logoSvg === null) {
        throw new RuntimeException('Không thể cập nhật nhãn logo TV Store.');
    }

    $inlineBrandLogoSvg = preg_replace(
        '~<svg\b~',
        '<svg aria-hidden="true" focusable="false"',
        $logoSvg,
        1
    );
    if ($inlineBrandLogoSvg === null) {
        throw new RuntimeException('Không thể chuẩn bị logo TV Store.');
    }
}
?>
