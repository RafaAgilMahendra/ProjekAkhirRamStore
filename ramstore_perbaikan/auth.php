<?php
declare(strict_types=1);

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = isset($_SERVER["HTTPS"])
        && $_SERVER["HTTPS"] !== ""
        && strtolower((string)$_SERVER["HTTPS"]) !== "off";

    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "domain"   => "",
        "secure"   => $isHttps,
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_start();
}

function getCsrfToken(): string
{
    startAppSession();
    if (empty($_SESSION["csrf_token"]) || !is_string($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function verifyCsrfToken(?string $token): bool
{
    startAppSession();
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    if (!is_string($sessionToken) || $sessionToken === "" || !is_string($token) || $token === "") {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

function isAdminLoggedIn(): bool
{
    startAppSession();
    $userId = $_SESSION["user_id"] ?? 0;
    $role   = strtolower(trim((string)($_SESSION["role"] ?? "")));

    return (int)$userId > 0 && $role === "admin";
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header("Location: login.php?required=admin");
        exit;
    }
}