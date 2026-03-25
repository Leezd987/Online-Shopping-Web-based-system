<?php

// avoid XSS
function h($value) {
    return htmlentities($value);
}

// get POST and trim values
function post($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

// get GET and trim values
function get($key, $default = '') {
    return trim($_GET[$key] ?? $default);
}

// check if the value is a POST request
function isPost() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

