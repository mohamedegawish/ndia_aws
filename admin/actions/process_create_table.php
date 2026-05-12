<?php
// Enable error logging for debugging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/store/admin/actions/php_errors.log');
error_reporting(E_ALL);

function log_message($message) {
    $log_file = 'C:/xampp/htdocs/store/admin/actions/debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

log_message('process_create_table.php accessed');

require_once '../../conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    log_message('POST request received: ' . print_r($_POST, true));

    $tableName = isset($_POST['tableName']) ? trim($_POST['tableName']) : '';
    $columnNames = isset($_POST['columnName']) ? $_POST['columnName'] : [];
    $dataTypes = isset($_POST['dataType']) ? $_POST['dataType'] : [];
    $lengths = isset($_POST['length']) ? $_POST['length'] : [];
    $autoIncrements = isset($_POST['autoIncrement']) ? $_POST['autoIncrement'] : [];
    $defaultForeignKey = isset($_POST['defaultForeignKey']) ? trim($_POST['defaultForeignKey']) : 'company_id';

    // Validate inputs
    if (empty($tableName) || empty($columnNames) || empty($dataTypes)) {
        log_message('Validation failed: Table name or columns missing');
        echo "Error: Table name and columns are required.";
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
        log_message("Validation failed: Invalid table name '$tableName'");
        echo "Error: Invalid table name. Use alphanumeric characters and underscores only.";
        exit;
    }

    $tableName = mysqli_real_escape_string($conn, $tableName);

    $columns = [];
    $autoIncrementIndex = -1;

    for ($i = 0; $i < count($columnNames); $i++) {
        if (!empty($autoIncrements[$i]) && $dataTypes[$i] === 'INT') {
            $autoIncrementIndex = $i;
            break;
        }
    }

    for ($i = 0; $i < count($columnNames); $i++) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $columnNames[$i])) {
            log_message("Validation failed: Invalid column name '{$columnNames[$i]}'");
            echo "Error: Invalid column name '{$columnNames[$i]}'. Use alphanumeric characters and underscores only.";
            exit;
        }

        $columnName = mysqli_real_escape_string($conn, $columnNames[$i]);
        $dataType = mysqli_real_escape_string($conn, $dataTypes[$i]);

        // Validate data type
        $validDataTypes = ['INT', 'VARCHAR', 'TEXT', 'DATE', 'FLOAT'];
        if (!in_array($dataType, $validDataTypes)) {
            log_message("Validation failed: Invalid data type '$dataType'");
            echo "Error: Invalid data type '$dataType'.";
            exit;
        }

        $length = '';
        if (!empty($lengths[$i]) && in_array($dataType, ['VARCHAR', 'INT', 'FLOAT'])) {
            $lengthValue = intval($lengths[$i]);
            if ($lengthValue > 0) {
                $length = "($lengthValue)";
            }
        }

        // Handle AUTO_INCREMENT
        $autoIncrement = '';
        $keyDefinition = '';
        if ($i === $autoIncrementIndex) {
            $autoIncrement = ' AUTO_INCREMENT';
            $keyDefinition = ' PRIMARY KEY';
        }

        $columns[] = "`$columnName` $dataType$length$autoIncrement$keyDefinition";
    }

    // Add foreign key column
    $columns[] = "`$defaultForeignKey` INT NOT NULL";

    // Check if companies table exists
    $companiesExists = false;
    $result = mysqli_query($conn, "SHOW TABLES LIKE 'companies'");
    if ($result && mysqli_num_rows($result) > 0) {
        $checkId = mysqli_query($conn, "SHOW COLUMNS FROM `companies` WHERE `Field` = 'id' AND `Key` = 'PRI'");
        if ($checkId && mysqli_num_rows($checkId) > 0) {
            $companiesExists = true;
        }
    }

    $columnsSql = implode(", ", $columns);
    $foreignKeySql = $companiesExists ? ", CONSTRAINT `fk_{$tableName}_company` FOREIGN KEY (`$defaultForeignKey`) REFERENCES `companies` (`id`) ON DELETE CASCADE" : "";

    $idColumn = $autoIncrementIndex === -1 ? "`id` INT AUTO_INCREMENT PRIMARY KEY," : "";

    $sql = "CREATE TABLE IF NOT EXISTS `$tableName` (
        $idColumn
        $columnsSql$foreignKeySql
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

    log_message("Executing SQL: $sql");

    // Execute query
    if (mysqli_query($conn, $sql)) {
        log_message("Table '$tableName' created successfully");
        echo "Table '$tableName' created successfully" . ($companiesExists ? " with foreign key to companies." : " without foreign key (companies table missing).");
    } else {
        $error = mysqli_error($conn);
        log_message("Error creating table: $error");
        echo "Error creating table: $error";
    }

    mysqli_close($conn);
} else {
    log_message('Invalid request method');
    echo "Invalid request method.";
}
?>