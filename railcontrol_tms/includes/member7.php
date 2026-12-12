<?php
declare(strict_types=1);

/**
 * Shared helpers for Member 7: GIS Mapping & Analytics.
 */
function member7_ensure_work_zones_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS work_zones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        zone_name VARCHAR(120) NOT NULL,
        description VARCHAR(500) NULL,
        latitude DECIMAL(10,7) NOT NULL,
        longitude DECIMAL(10,7) NOT NULL,
        radius_m INT NOT NULL DEFAULT 500,
        status ENUM('Active','Restricted','Completed') NOT NULL DEFAULT 'Active',
        created_by INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_work_zones_status (status),
        CONSTRAINT fk_work_zones_user FOREIGN KEY (created_by)
            REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function member7_csrf_token(): string
{
    if (empty($_SESSION['member7_csrf'])) {
        $_SESSION['member7_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['member7_csrf'];
}

function member7_verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $known = (string) ($_SESSION['member7_csrf'] ?? '');

    if ($known === '' || !hash_equals($known, $submitted)) {
        throw new RuntimeException('Your session token has expired. Refresh the page and try again.');
    }
}

function member7_set_flash(string $type, string $message): void
{
    $_SESSION['member7_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function member7_get_flash(): ?array
{
    if (empty($_SESSION['member7_flash'])) {
        return null;
    }

    $flash = $_SESSION['member7_flash'];
    unset($_SESSION['member7_flash']);

    return is_array($flash) ? $flash : null;
}

function member7_csv_safe(mixed $value): string
{
    $text = (string) ($value ?? '');

    // Prevent spreadsheet formula execution when CSV files are opened.
    if (preg_match('/^[\s]*[=+\-@]/u', $text)) {
        $text = "'" . $text;
    }

    return $text;
}

function member7_send_csv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        http_response_code(500);
        exit('Unable to create CSV export.');
    }

    // UTF-8 BOM helps Microsoft Excel display Chinese and other Unicode text correctly.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, array_map('member7_csv_safe', $headers));

    foreach ($rows as $row) {
        fputcsv($output, array_map('member7_csv_safe', $row));
    }

    fclose($output);
    exit;
}
