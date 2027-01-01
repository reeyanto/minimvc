<?php
namespace MiniMvc\Cores;

class Request {
    /** Override input programatik (diisi via merge(), sejak v1.5.0). */
    private array $merged = [];

    public function getMethod(): string {
        return $_SERVER['REQUEST_METHOD'];
    }

    public function all(): array {
        return array_merge($_GET, $_POST, $this->jsonBody(), $this->merged);
    }

    /**
     * Tambahkan/override nilai input secara programatik sebelum validate()
     * (mis. slug yang digenerate otomatis). Sejak v1.5.0.
     */
    public function merge(array $data): void {
        $this->merged = array_merge($this->merged, $data);
    }

    public function input(string $key, $default = null) {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    public function jsonBody(): array {
        $content = file_get_contents('php://input');
        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }

    public function validate(array $rules): array {
        $data = $this->all();
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = explode('|', $ruleString);

            // nullable: lewati semua rule lain bila nilai kosong (sejak v1.5.0).
            if (in_array('nullable', $ruleList, true) && empty($data[$field])) {
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }
                if ($rule === 'required' && empty($data[$field])) {
                    $errors[$field][] = "The $field field is required.";
                }
                if ($rule === 'email' && !empty($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "The $field must be a valid email address.";
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) explode(':', $rule)[1];
                    if (!empty($data[$field]) && strlen($data[$field]) < $min) {
                        $errors[$field][] = "The $field must be at least $min characters.";
                    }
                }
                // Sejak v1.5.0: numeric, in:, unique:, exists:
                if ($rule === 'numeric' && !empty($data[$field]) && !is_numeric($data[$field])) {
                    $errors[$field][] = "The $field must be a number.";
                }
                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!empty($data[$field]) && !in_array($data[$field], $allowed, true)) {
                        $errors[$field][] = "The selected $field is invalid.";
                    }
                }
                if (str_starts_with($rule, 'unique:')) {
                    [$table, $column, $except] = array_pad(explode(',', substr($rule, 7)), 3, null);
                    if (!empty($data[$field])) {
                        $qb = new QueryBuilder(Database::getInstance(), $table);
                        $qb->where($column, '=', $data[$field]);
                        if ($except !== null && $except !== '') {
                            $qb->where('id', '!=', $except);
                        }
                        if ($qb->first()) {
                            $errors[$field][] = "The $field has already been taken.";
                        }
                    }
                }
                if (str_starts_with($rule, 'exists:')) {
                    [$table, $column] = array_pad(explode(',', substr($rule, 7)), 2, 'id');
                    if (!empty($data[$field])) {
                        $qb = new QueryBuilder(Database::getInstance(), $table);
                        if (!$qb->where($column, '=', $data[$field])->first()) {
                            $errors[$field][] = "The selected $field is invalid.";
                        }
                    }
                }
            }
        }

        if (!empty($errors)) {
            if ($this->wantsJson()) {
                http_response_code(422);
                header('Content-Type: application/json');
                echo json_encode(['errors' => $errors]);
                exit;
            }

            // Request form HTML: simpan error + old input ke session flash,
            // lalu redirect balik ke halaman form (Referer).
            $this->flash('errors', $errors);
            $this->flash('old', array_diff_key($data, array_flip(['password', 'password_confirmation'])));
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'));
            exit;
        }

        return $data;
    }

    /**
     * Apakah client mengharapkan respons JSON?
     * True bila header X-Requested-With: XMLHttpRequest (AJAX)
     * atau Accept berisi application/json (API client / fetch).
     */
    public function wantsJson(): bool {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = str_contains(strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'xmlhttprequest');
        return $xhr || str_contains($accept, 'application/json');
    }

    /**
     * Simpan data sekali-pakai untuk request berikutnya (session flash).
     */
    public function flash(string $key, $value): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Ambil data flash sekali-pakai (otomatis dihapus setelah dibaca).
     */
    public function getFlash(string $key, $default = null) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * Rules validasi default Form Request.
     * Override di subclass, mis. return ['name' => 'required|min:3'];
     */
    public function rules(): array {
        return [];
    }

    /**
     * Menjalankan validate() memakai rules() milik Form Request.
     * Dipanggil otomatis oleh Router saat subclass Request di-inject ke controller.
     */
    public function validateRequest(): array {
        return $this->validate($this->rules());
    }
}
