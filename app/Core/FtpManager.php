<?php
class FtpManager {
    private mixed $connection = null;
    private string $root;

    public function __construct() {
        $this->root = __DIR__ . '/../../storage/evidencias';
        if (!is_dir($this->root)) mkdir($this->root, 0777, true);
    }

    public function connect(): bool {
        $host = $_ENV['FTP_HOST'] ?? '';
        if ($host === '' || !function_exists('ftp_connect')) return false;
        $this->connection = ftp_connect($host, (int) ($_ENV['FTP_PORT'] ?? 21));
        return $this->connection && ftp_login(
            $this->connection,
            (string) ($_ENV['FTP_USER'] ?? ''),
            (string) ($_ENV['FTP_PASS'] ?? '')
        );
    }

    public function close(): void {
        if (is_resource($this->connection)) ftp_close($this->connection);
    }

    public function isRemote(): bool {
        return is_resource($this->connection);
    }

    public function list(string $directory = ''): array {
        if (!$this->isRemote()) {
            $dir = $this->root . ($directory ? '/' . trim($directory, '/') : '');
            if (!is_dir($dir)) return [];
            $items = [];
            foreach (glob($dir . '/*') ?: [] as $file) {
                $items[] = ['name' => basename($file), 'size' => is_file($file) ? filesize($file) : null, 'dir' => is_dir($file)];
            }
            return $items;
        }
        $items = [];
        foreach (ftp_nlist($this->connection, $directory ?: '.') ?: [] as $path) {
            $items[] = ['name' => basename($path), 'size' => ftp_size($this->connection, $path), 'dir' => false];
        }
        return $items;
    }

    public function upload(string $source, string $name): bool {
        return $this->isRemote()
            ? ftp_put($this->connection, $name, $source, FTP_BINARY)
            : (bool) copy($source, $this->root . '/' . basename($name));
    }

    public function delete(string $name): bool {
        return $this->isRemote()
            ? ftp_delete($this->connection, $name)
            : (is_file($this->root . '/' . basename($name)) && unlink($this->root . '/' . basename($name)));
    }

    public function mkdir(string $name): bool {
        return $this->isRemote()
            ? (bool) ftp_mkdir($this->connection, $name)
            : (is_dir($this->root . '/' . basename($name)) || mkdir($this->root . '/' . basename($name), 0777, true));
    }

    public function rmdir(string $name): bool {
        return $this->isRemote()
            ? ftp_rmdir($this->connection, $name)
            : (is_dir($this->root . '/' . basename($name)) && rmdir($this->root . '/' . basename($name)));
    }

    public function download(string $name, string $target): bool {
        return $this->isRemote()
            ? ftp_get($this->connection, $target, $name, FTP_BINARY)
            : (is_file($this->root . '/' . basename($name)) && copy($this->root . '/' . basename($name), $target));
    }
}
