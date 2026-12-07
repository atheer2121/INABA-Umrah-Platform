<?php
/**
 * INABA (إنابة) — Secure Initial General Administrator Provisioning Utility
 * 
 * Target DBMS: MySQL / MariaDB (u910275153_inaba_db)
 * Target Environment: Hostinger Production (PHP 8.3+)
 * 
 * STRICT SECURITY CONSTRAINTS:
 * - CLI ONLY (Never accessible via HTTP/Web).
 * - Atomic Transaction (Prepared statements, zero raw SQL concatenation).
 * - Application-native Bcrypt Hashing (PASSWORD_DEFAULT).
 * - Anti-Duplicate Guard: Halts if any administrator already exists.
 * - Idempotency Lock: Writes a permanent lock file upon completion.
 * - Credential Protection: Passwords are never logged or stored in plaintext.
 * - Local XAMPP Defense: Warns and demands confirmation if connected to local database.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// 1. Enforce Strict CLI SAPI Execution (Zero Web Access)
// ---------------------------------------------------------------------
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("403 Forbidden: This provisioning utility must only be executed via the command line interface (CLI).\n");
}

// ---------------------------------------------------------------------
// 2. Check Idempotency Lock File
// ---------------------------------------------------------------------
$lockFile = __DIR__ . '/.admin_provisioned.lock';
if (file_exists($lockFile)) {
    fwrite(STDERR, "\n[SECURITY LOCKOUT] An administrator account has already been provisioned.\n");
    fwrite(STDERR, "Lock file located at: {$lockFile}\n");
    fwrite(STDERR, "For system security, this provisioning utility cannot be executed again.\n\n");
    exit(1);
}

// ---------------------------------------------------------------------
// 3. Load Application Bootstrap & Core Services
// ---------------------------------------------------------------------
$bootstrapPath = __DIR__ . '/../bootstrap.php';
if (!file_exists($bootstrapPath)) {
    fwrite(STDERR, "[FATAL] Cannot locate backend bootstrap at: {$bootstrapPath}\n");
    exit(1);
}
require_once $bootstrapPath;

// Helper: prompt input from terminal
function prompt(string $message, string $default = ''): string {
    $promptMsg = $default !== '' ? "{$message} [{$default}]: " : "{$message}: ";
    echo $promptMsg;
    $input = trim((string)fgets(STDIN));
    return $input !== '' ? $input : $default;
}

// Helper: prompt password securely with confirmation
function promptPassword(): string {
    while (true) {
        echo "Administrator Password (min 12 chars): ";
        $pass1 = trim((string)fgets(STDIN));

        if (mb_strlen($pass1, 'UTF-8') < 12) {
            echo "[-] Error: Password must be at least 12 characters long for administrator accounts.\n";
            continue;
        }

        // Strength checks: uppercase, lowercase, digit
        if (!preg_match('/[A-Z]/', $pass1) || !preg_match('/[a-z]/', $pass1) || !preg_match('/[0-9]/', $pass1)) {
            echo "[-] Error: Password must include at least one uppercase letter, one lowercase letter, and one number.\n";
            continue;
        }

        echo "Confirm Administrator Password: ";
        $pass2 = trim((string)fgets(STDIN));

        if ($pass1 !== $pass2) {
            echo "[-] Error: Passwords do not match. Please re-enter.\n";
            continue;
        }

        return $pass1;
    }
}

// ---------------------------------------------------------------------
// 4. Output Environment Banner & Safeguard Local Database
// ---------------------------------------------------------------------
$dbConfig = require __DIR__ . '/../config/database.php';
$targetDb = (string)($dbConfig['database'] ?? 'unknown');
$targetHost = (string)($dbConfig['host'] ?? 'localhost');
$targetUser = (string)($dbConfig['username'] ?? 'unknown');
$appEnv = (string)config('app_env', 'unknown');

echo "\n=====================================================================\n";
echo " INABA Platform (إنابة) — Initial Administrator Provisioning\n";
echo "=====================================================================\n";
echo " Environment      : {$appEnv}\n";
echo " Target Host      : {$targetHost}\n";
echo " Target Database  : {$targetDb}\n";
echo " DB User          : {$targetUser}\n";
echo " PHP Version      : " . PHP_VERSION . "\n";
echo "=====================================================================\n\n";

// Guard against unintentional modification of local development database
$isLocalDb = ($targetDb === 'inaba_db' || $targetHost === '127.0.0.1' || $targetHost === 'localhost');
if ($appEnv === 'local' && $targetDb === 'inaba_db') {
    echo "[WARNING] You are currently connected to the local development database ('inaba_db').\n";
    echo "If you intend to provision for production on Hostinger, ensure that\n";
    echo "'backend/config/database.production.php' is active with 'u910275153_inaba_db'.\n\n";
    $confirmLocal = prompt("Do you want to proceed on the LOCAL database? (yes/no)", "no");
    if (strtolower($confirmLocal) !== 'yes') {
        echo "Aborted by user.\n";
        exit(0);
    }
}

// ---------------------------------------------------------------------
// 5. Connect to Database & Perform Pre-Flight Integrity Checks
// ---------------------------------------------------------------------
try {
    $pdo = Database::getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "[FATAL] Failed to establish database connection: " . $e->getMessage() . "\n");
    exit(1);
}

// Check A: Does an administrator already exist?
$stmtCheckAdmin = $pdo->query('
    SELECT u.`id`, u.`full_name`, u.`email`, u.`created_at`
    FROM `users` u
    JOIN `user_roles` ur ON u.`id` = ur.`user_id`
    JOIN `roles` r ON ur.`role_id` = r.`id`
    WHERE r.`role_name` = \'admin\'
    LIMIT 1
');
$existingAdmin = $stmtCheckAdmin->fetch(PDO::FETCH_ASSOC);

if ($existingAdmin) {
    fwrite(STDERR, "\n[SECURITY HALT] An administrator account already exists in this database!\n");
    fwrite(STDERR, "---------------------------------------------------------------------\n");
    fwrite(STDERR, " Existing Admin ID : #{$existingAdmin['id']}\n");
    fwrite(STDERR, " Existing Admin    : {$existingAdmin['full_name']} <{$existingAdmin['email']}>\n");
    fwrite(STDERR, " Provisioned Date  : {$existingAdmin['created_at']}\n");
    fwrite(STDERR, "---------------------------------------------------------------------\n");
    fwrite(STDERR, "For security reasons, this one-time provisioning utility will not create\n");
    fwrite(STDERR, "additional administrators. Please sign in via the existing account at:\n");
    fwrite(STDERR, "https://novacore.blog/auth/login.php\n\n");
    exit(1);
}

// Check B: Verify the 'admin' role exists in roles table
$stmtRole = $pdo->prepare('SELECT `id`, `role_name`, `display_name_ar` FROM `roles` WHERE `role_name` = :name LIMIT 1');
$stmtRole->execute([':name' => 'admin']);
$adminRole = $stmtRole->fetch(PDO::FETCH_ASSOC);

if (!$adminRole) {
    fwrite(STDERR, "[FATAL] Role 'admin' does not exist in `roles` catalog table.\n");
    fwrite(STDERR, "Please verify that 'database/seed.production.sql' was imported correctly.\n");
    exit(1);
}
$adminRoleId = (int)$adminRole['id'];
echo "[✓] Verified catalog role: 'admin' (ID: {$adminRoleId}, {$adminRole['display_name_ar']})\n";
echo "[✓] Verified zero existing administrators. Ready to provision.\n\n";

// ---------------------------------------------------------------------
// 6. Collect Administrator Details Interactively
// ---------------------------------------------------------------------
echo "--- Step 1: Administrator Personal Information ---\n";
while (true) {
    $fullName = prompt("Administrator Full Legal Name (3-120 chars)");
    if (mb_strlen($fullName, 'UTF-8') >= 3 && mb_strlen($fullName, 'UTF-8') <= 120) {
        break;
    }
    echo "[-] Full name must be between 3 and 120 characters.\n";
}

echo "\n--- Step 2: National / Government Identity Details ---\n";
echo "  1) national_id (الهوية الوطنية - SAU)\n";
echo "  2) iqama       (الإقامة النظامية - SAU)\n";
echo "  3) passport    (جواز السفر المعتمد)\n";
$idTypeChoice = prompt("Select Identity Type [1, 2, or 3]", "1");
$identityType = match ($idTypeChoice) {
    '2' => 'iqama',
    '3' => 'passport',
    default => 'national_id',
};

$countryCode = 'SAU';
if ($identityType === 'passport') {
    $countryCode = strtoupper(prompt("Passport Issuing Country Code (ISO 3-letter e.g. SAU, EGY, GBR)", "SAU"));
}

while (true) {
    $identityNumber = prompt("Identity / Passport Number");
    if (mb_strlen($identityNumber, 'UTF-8') >= 6 && mb_strlen($identityNumber, 'UTF-8') <= 30) {
        // Check uniqueness in database
        $stmtChkId = $pdo->prepare('
            SELECT COUNT(*) FROM `users` 
            WHERE `identity_type` = :t AND `identity_issuing_country_code` = :c AND `identity_number` = :n
        ');
        $stmtChkId->execute([':t' => $identityType, ':c' => $countryCode, ':n' => $identityNumber]);
        if ((int)$stmtChkId->fetchColumn() > 0) {
            echo "[-] This identity number is already registered to an existing account.\n";
            continue;
        }
        break;
    }
    echo "[-] Identity number must be between 6 and 30 characters.\n";
}

echo "\n--- Step 3: Contact & Authentication Credentials ---\n";
while (true) {
    $email = strtolower(prompt("Administrator Email Address"));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email, 'UTF-8') <= 120) {
        $stmtChkEmail = $pdo->prepare('SELECT COUNT(*) FROM `users` WHERE `email` = :e');
        $stmtChkEmail->execute([':e' => $email]);
        if ((int)$stmtChkEmail->fetchColumn() > 0) {
            echo "[-] This email address is already registered to another user.\n";
            continue;
        }
        break;
    }
    echo "[-] Invalid email format or length exceeds 120 characters.\n";
}

while (true) {
    $phoneNumber = prompt("Mobile Phone Number (e.g. +966501234567 or 0501234567)");
    if (mb_strlen($phoneNumber, 'UTF-8') >= 9 && mb_strlen($phoneNumber, 'UTF-8') <= 30) {
        $stmtChkPhone = $pdo->prepare('SELECT COUNT(*) FROM `users` WHERE `phone_number` = :p');
        $stmtChkPhone->execute([':p' => $phoneNumber]);
        if ((int)$stmtChkPhone->fetchColumn() > 0) {
            echo "[-] This phone number is already registered to another user.\n";
            continue;
        }
        break;
    }
    echo "[-] Phone number must be between 9 and 30 characters.\n";
}

$rawPassword = promptPassword();

// ---------------------------------------------------------------------
// 7. Review & Confirmation
// ---------------------------------------------------------------------
echo "\n=====================================================================\n";
echo " REVIEW PROVISIONING PARAMETERS BEFORE EXECUTION\n";
echo "=====================================================================\n";
echo " Full Name     : {$fullName}\n";
echo " Identity      : {$identityType} ({$countryCode}) - {$identityNumber}\n";
echo " Email         : {$email}\n";
echo " Phone Number  : {$phoneNumber}\n";
echo " System Role   : admin (ID: {$adminRoleId} - {$adminRole['display_name_ar']})\n";
echo " Account State : active\n";
echo " Hash Algorithm: BCRYPT (cost 10) per PASSWORD_DEFAULT\n";
echo "=====================================================================\n\n";

$confirm = prompt("Execute atomic administrator provisioning now? (yes/no)", "no");
if (strtolower($confirm) !== 'yes') {
    echo "Provisioning cancelled by user. No database changes were made.\n";
    exit(0);
}

// ---------------------------------------------------------------------
// 8. Atomic Database Transaction Execution
// ---------------------------------------------------------------------
echo "\n[+] Generating cryptographic password hash...\n";
$passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

echo "[+] Executing atomic database transaction...\n";
$pdo->beginTransaction();

try {
    // Step A: Insert base user record
    $stmtInsertUser = $pdo->prepare('
        INSERT INTO `users` (
            `identity_type`,
            `identity_issuing_country_code`,
            `identity_number`,
            `full_name`,
            `email`,
            `phone_number`,
            `password_hash`,
            `account_status`,
            `created_at`,
            `updated_at`
        ) VALUES (
            :identity_type,
            :identity_issuing_country_code,
            :identity_number,
            :full_name,
            :email,
            :phone_number,
            :password_hash,
            \'active\',
            NOW(),
            NOW()
        )
    ');

    $stmtInsertUser->execute([
        ':identity_type'                 => $identityType,
        ':identity_issuing_country_code' => $countryCode,
        ':identity_number'               => $identityNumber,
        ':full_name'                     => $fullName,
        ':email'                         => $email,
        ':phone_number'                  => $phoneNumber,
        ':password_hash'                 => $passwordHash,
    ]);

    $newUserId = (int)$pdo->lastInsertId();

    if ($newUserId <= 0) {
        throw new RuntimeException("Failed to retrieve generated user ID.");
    }

    // Step B: Assign 'admin' role in user_roles junction
    $stmtInsertRole = $pdo->prepare('
        INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_at`, `assigned_by`)
        VALUES (:user_id, :role_id, NOW(), NULL)
    ');

    $stmtInsertRole->execute([
        ':user_id' => $newUserId,
        ':role_id' => $adminRoleId,
    ]);

    // Step C: Commit transaction
    $pdo->commit();
    echo "[✓] Database transaction committed successfully!\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "\n[FATAL ERROR] Provisioning transaction rolled back due to error:\n");
    fwrite(STDERR, $e->getMessage() . "\n\n");
    exit(1);
}

// ---------------------------------------------------------------------
// 9. Post-Execution Relational Verification
// ---------------------------------------------------------------------
$stmtVerify = $pdo->prepare('
    SELECT u.`id`, u.`full_name`, u.`email`, u.`phone_number`, u.`account_status`, 
           r.`role_name`, r.`display_name_ar`, ur.`assigned_at`
    FROM `users` u
    JOIN `user_roles` ur ON u.`id` = ur.`user_id`
    JOIN `roles` r ON ur.`role_id` = r.`id`
    WHERE u.`id` = :id AND r.`role_name` = \'admin\'
    LIMIT 1
');
$stmtVerify->execute([':id' => $newUserId]);
$verifiedRecord = $stmtVerify->fetch(PDO::FETCH_ASSOC);

if (!$verifiedRecord) {
    fwrite(STDERR, "[WARNING] Integrity check failed: Could not verify admin role mapping after commit.\n");
    exit(1);
}

// ---------------------------------------------------------------------
// 10. Write Idempotency Lock File
// ---------------------------------------------------------------------
$lockContent = sprintf(
    "PROVISIONED_AT=%s\nUSER_ID=%d\nEMAIL=%s\nROLE=admin\nDB=%s\n",
    date('c'),
    $newUserId,
    $email,
    $targetDb
);
@file_put_contents($lockFile, $lockContent);

// ---------------------------------------------------------------------
// 11. Final Success Report & Post-Provisioning Hardening
// ---------------------------------------------------------------------
echo "\n=====================================================================\n";
echo " [SUCCESS] INITIAL GENERAL ADMINISTRATOR PROVISIONED SUCCESSFULLY!\n";
echo "=====================================================================\n";
echo " User ID         : #{$verifiedRecord['id']}\n";
echo " Full Name       : {$verifiedRecord['full_name']}\n";
echo " Email (Login)   : {$verifiedRecord['email']}\n";
echo " Phone Number    : {$verifiedRecord['phone_number']}\n";
echo " Account Status  : {$verifiedRecord['account_status']}\n";
echo " Assigned Role   : {$verifiedRecord['role_name']} ({$verifiedRecord['display_name_ar']})\n";
echo " Assigned At     : {$verifiedRecord['assigned_at']}\n";
echo " Portal URL      : https://novacore.blog/auth/login.php\n";
echo " Admin Dashboard : https://novacore.blog/admin/index.php\n";
echo "=====================================================================\n\n";

echo "MANDATORY POST-PROVISIONING SECURITY STEPS:\n";
echo "1. Verify login at: https://novacore.blog/auth/login.php\n";
echo "2. Delete this provisioning script from Hostinger to prevent any further execution:\n";
echo "   rm " . escapeshellarg(__FILE__) . "\n";
echo "3. Ensure the lock file is preserved:\n";
echo "   {$lockFile}\n\n";

// Optional prompt to self-delete right now
$deleteNow = prompt("Would you like to automatically delete this provisioning script now? (yes/no)", "no");
if (strtolower($deleteNow) === 'yes') {
    if (@unlink(__FILE__)) {
        echo "[✓] Provisioning script securely deleted from filesystem.\n";
    } else {
        echo "[!] Notice: Please manually remove this file via File Manager or SSH.\n";
    }
}

