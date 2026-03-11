<?php
// includes/html_helpers.php

function inputField(
    string $label,
    string $name,
    string $type      = 'text',
    string $value     = '',
    bool   $required  = false,
    string $placeholder = ''
): void {
    $req = $required ? 'required' : '';
    $ph  = htmlspecialchars($placeholder);
    $val = ($type !== 'password') ? 'value="' . htmlspecialchars($value) . '"' : '';
    echo <<<HTML
    <div class="form-group">
        <label for="{$name}">{$label}</label>
        <input type="{$type}" id="{$name}" name="{$name}" {$val}
               placeholder="{$ph}" {$req} class="form-control">
    </div>
    HTML;
}

function textareaField(
    string $label,
    string $name,
    string $value    = '',
    int    $rows     = 4,
    bool   $required = false
): void {
    $req = $required ? 'required' : '';
    $val = htmlspecialchars($value);
    echo <<<HTML
    <div class="form-group">
        <label for="{$name}">{$label}</label>
        <textarea id="{$name}" name="{$name}" rows="{$rows}"
                  class="form-control" {$req}>{$val}</textarea>
    </div>
    HTML;
}

function showErrors(array $errors): void {
    if (empty($errors)) return;
    echo '<div class="alert alert-error"><ul>';
    foreach ($errors as $e) {
        echo '<li>' . htmlspecialchars($e) . '</li>';
    }
    echo '</ul></div>';
}

function showFlash(string $key = 'success'): void {
    if (empty($_SESSION[$key])) return;
    $cls = ($key === 'error') ? 'alert-error' : 'alert-success';
    echo '<div class="alert ' . $cls . '">' . htmlspecialchars($_SESSION[$key]) . '</div>';
    unset($_SESSION[$key]);
}
