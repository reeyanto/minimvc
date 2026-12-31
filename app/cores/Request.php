<?php
namespace MiniMvc\Cores;

class Request {
    public function getMethod(): string {
        return $_SERVER['REQUEST_METHOD'];
    }

    public function all(): array {
        return array_merge($_GET, $_POST, $this->jsonBody());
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
            foreach ($ruleList as $rule) {
                if ($rule === 'required' && empty($data[$field])) {
                    $errors[$field][] = "Field $field wajib diisi.";
                }
                if ($rule === 'email' && !empty($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "Format email tidak valid.";
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) explode(':', $rule)[1];
                    if (!empty($data[$field]) && strlen($data[$field]) < $min) {
                        $errors[$field][] = "Field $field minimal $min karakter.";
                    }
                }
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(['errors' => $errors]);
            exit;
        }

        return $data;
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
