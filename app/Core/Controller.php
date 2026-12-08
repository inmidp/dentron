<?php
abstract class Controller {
    protected function view(string $view, array $data = []): void {
        extract($data);
        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/layout/navbar.php';
        require __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }

    protected function json(array $data, int $status = 200): void {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
