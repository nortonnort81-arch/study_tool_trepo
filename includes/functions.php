<?php
/**
 * Shared utility functions.
 */

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonError(string $message, int $code = 400): void {
    jsonResponse(['success' => false, 'error' => $message], $code);
}

function jsonSuccess(array $data = []): void {
    jsonResponse(array_merge(['success' => true], $data));
}

/**
 * Verify ownership: checks user_id column matches current user.
 */
function ownsRecord(PDO $pdo, string $table, int $id, int $userId): bool {
    $stmt = $pdo->prepare("SELECT id FROM `{$table}` WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    return (bool)$stmt->fetch();
}

/**
 * Validate CSRF token from POST body or JSON body.
 */
function requireCsrf(): void {
    $token = $_POST['csrf_token']
        ?? (json_decode(file_get_contents('php://input'), true)['csrf_token'] ?? '');
    if (!verifyCsrf((string)$token)) {
        jsonError('Invalid CSRF token', 403);
    }
}

/**
 * Parse JSON body from request.
 */
function jsonBody(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}
