<?php
require_once 'interface_form.php';

class FormGenerator implements FormGeneratorInterface
{
    private string $action;
    private string $method;
    private array $fields = [];
    private array $errors = [];

    public function __construct(string $action, string $method)
    {
        $this->action = $action;
        $this->method = strtoupper($method);

        if (!in_array($this->method, ['POST', 'GET'])) {
            $this->method = 'POST';
        }
    }

    public function addField(string $name, string $type, string $label, array $attributes = []): void
    {
        $this->fields[$name] = [
            'name' => $name,
            'type' => $type,
            'label' => $label,
            'attributes' => $attributes
        ];
    }

    public function render(): void
    {
        echo '<form action="' . htmlspecialchars($this->action) . '" method="' . htmlspecialchars($this->method) . '" enctype="multipart/form-data">';

        foreach ($this->fields as $field) {
            $name = $field['name'];
            $type = $field['type'];
            $label = $field['label'];
            $attributes = $field['attributes'];

            echo '<div style="margin-bottom: 15px;">';
            echo '<label for="' . htmlspecialchars($attributes['id'] ?? $name) . '">' . htmlspecialchars($label) . '</label><br>';

            $htmlAttributes = $this->buildAttributes($attributes);

            if ($type === 'textarea') {
                $value = htmlspecialchars($_POST[$name] ?? '');
                echo '<textarea name="' . htmlspecialchars($name) . '" ' . $htmlAttributes . '>' . $value . '</textarea>';
            } elseif ($type === 'select') {
                echo '<select name="' . htmlspecialchars($name) . '" ' . $htmlAttributes . '>';
                echo '<option value="">-- Choisir --</option>';

                foreach ($attributes['options'] ?? [] as $option) {
                    $selected = (isset($_POST[$name]) && $_POST[$name] === $option) ? 'selected' : '';
                    echo '<option value="' . htmlspecialchars($option) . '" ' . $selected . '>' . htmlspecialchars($option) . '</option>';
                }

                echo '</select>';
            } else {
                $value = ($type !== 'file') ? htmlspecialchars($_POST[$name] ?? '') : '';
                echo '<input type="' . htmlspecialchars($type) . '" name="' . htmlspecialchars($name) . '" value="' . $value . '" ' . $htmlAttributes . '>';
            }

            if (isset($this->errors[$name])) {
                echo '<p style="color: red; margin: 5px 0 0;">' . htmlspecialchars($this->errors[$name]) . '</p>';
            }

            echo '</div>';
        }

        echo '<button type="submit">Envoyer</button>';
        echo '</form>';
    }

    public function handleSubmission(): bool
    {
        $this->errors = [];
        $data = ($this->method === 'POST') ? $_POST : $_GET;

        foreach ($this->fields as $field) {
            $name = $field['name'];
            $type = $field['type'];
            $attributes = $field['attributes'];
            $required = $attributes['required'] ?? false;

            if ($type === 'file') {
                $this->validateFile($name, $required);
                continue;
            }

            $value = trim($data[$name] ?? '');

            if ($required && $value === '') {
                $this->errors[$name] = 'Ce champ est obligatoire.';
                continue;
            }

            if ($type === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$name] = 'Adresse email invalide.';
                continue;
            }

            if ($name === 'message' && $value !== '' && strlen($value) < 10) {
                $this->errors[$name] = 'Le message doit contenir au moins 10 caractères.';
                continue;
            }
        }

        return empty($this->errors);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function buildAttributes(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $key => $value) {
            if ($key === 'options') {
                continue;
            }

            if (is_bool($value)) {
                if ($value === true) {
                    $html .= ' ' . htmlspecialchars($key);
                }
            } else {
                $html .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars((string)$value) . '"';
            }
        }

        return $html;
    }

    private function validateFile(string $name, bool $required): void
    {
        if (!isset($_FILES[$name]) || $_FILES[$name]['error'] === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                $this->errors[$name] = 'Le fichier est obligatoire.';
            }
            return;
        }

        if ($_FILES[$name]['error'] !== UPLOAD_ERR_OK) {
            $this->errors[$name] = 'Erreur lors du téléchargement du fichier.';
            return;
        }

        $maxSize = 2 * 1024 * 1024; // 2 Mo
        if ($_FILES[$name]['size'] > $maxSize) {
            $this->errors[$name] = 'Le fichier ne doit pas dépasser 2 Mo.';
            return;
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        $fileType = mime_content_type($_FILES[$name]['tmp_name']);

        if (!in_array($fileType, $allowedTypes)) {
            $this->errors[$name] = 'Type de fichier non autorisé. Formats acceptés : JPEG, PNG, PDF.';
            return;
        }
    }
}
?>
