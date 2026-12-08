<?php
class AuthController extends Controller {
    public function login(): void {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if (Auth::attempt($email, $password)) redirect('/dashboard');
            $error = 'Usuario o contraseña incorrectos.';
        }
        $this->view('auth/login', ['error' => $error]);
    }

    public function forgot(): void {
        $message = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $token = bin2hex(random_bytes(32));
            $stmt = Database::connection()->prepare(
                'INSERT INTO password_resets(email,token,expires_at) VALUES (:email,:token,DATE_ADD(NOW(),INTERVAL 30 MINUTE))
                 ON DUPLICATE KEY UPDATE token=VALUES(token),expires_at=VALUES(expires_at)'
            );
            $stmt->execute(['email' => $email, 'token' => hash('sha256', $token)]);
            $message = 'Si el correo existe, se generó un enlace de recuperación. Token: ' . $token;
        }
        $this->view('auth/forgot', ['message' => $message]);
    }

    public function reset(): void {
        $error = null;
        $message = null;
        $token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirmation'] ?? '');
            if (strlen($password) < 8) $error = 'La contraseña debe tener al menos 8 caracteres.';
            elseif ($password !== $confirm) $error = 'Las contraseñas no coinciden.';
            else {
                $hashToken = hash('sha256', $token);
                $stmt = Database::connection()->prepare('SELECT email FROM password_resets WHERE token=:token AND expires_at > NOW()');
                $stmt->execute(['token' => $hashToken]);
                $email = $stmt->fetchColumn();
                if (!$email) $error = 'El enlace no es válido o ha expirado.';
                else {
                    $up = Database::connection()->prepare('UPDATE usuarios SET password=:password WHERE email=:email');
                    $up->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'email' => $email]);
                    Database::connection()->prepare('DELETE FROM password_resets WHERE email=:email')->execute(['email' => $email]);
                    $message = 'Contraseña actualizada.';
                }
            }
        }
        $this->view('auth/reset', ['error' => $error, 'message' => $message, 'token' => $token]);
    }
}
