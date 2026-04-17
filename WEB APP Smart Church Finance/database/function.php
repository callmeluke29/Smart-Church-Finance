<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Initialize Environment Variables
if (file_exists(dirname(__DIR__) . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->load();
}

require_once dirname(__DIR__) . '/database/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Security Configurations
define('APP_API_KEY', $_ENV['APP_API_KEY'] ?? 'innovatech_secure_token_default');
define('ALLOWED_ORIGINS', explode(',', $_ENV['ALLOWED_ORIGINS'] ?? '*'));

/**
 * DBFunctions Class
 * Provides secured CRUD operations and utility services (Email, SMS)
 */
class DBFunctions
{
    private $conn;
    private $sms_api_token;
    private $email_config;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
        if (!$this->conn) {
            die(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
        }

        // Load configs from environment
        $this->sms_api_token = $_ENV['SMS_API_TOKEN'] ?? '';
        $this->email_config = [
            'host' => $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com',
            'auth' => true,
            'username' => $_ENV['MAIL_USERNAME'] ?? '',
            'password' => $_ENV['MAIL_PASSWORD'] ?? '',
            'secure' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
            'port' => $_ENV['MAIL_PORT'] ?? 587,
            'from_email' => $_ENV['MAIL_FROM_ADDRESS'] ?? '',
            'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'GoServePH System'
        ];
    }

    /**
     * Security: Sanitize Table/Column Names
     */
    private function sanitizeIdentifier($name)
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }

    /**
     * Security: Verify API Token
     */
    public function verifyAuth($token)
    {
        return $token === APP_API_KEY;
    }

    // --- CRUD OPERATIONS ---

    public function insert($table, $data)
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            $columns = implode(", ", array_map([$this, 'sanitizeIdentifier'], array_keys($data)));
            $placeholders = ":" . implode(", :", array_keys($data));

            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            $stmt = $this->conn->prepare($sql);

            $stmt->execute($data);
            return [
                'status' => 'success',
                'message' => 'Inserted successfully',
                'id' => $this->conn->lastInsertId()
            ];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function update($table, $data, $conditions = [])
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            $set_clause = implode(", ", array_map(function ($key) {
                $cleanKey = $this->sanitizeIdentifier($key);
                return "$cleanKey = :set_$cleanKey";
            }, array_keys($data)));

            if (empty($conditions)) {
                return ['status' => 'error', 'message' => 'Update requires conditions'];
            }

            $condition_clause = implode(" AND ", array_map(function ($key) {
                $cleanKey = $this->sanitizeIdentifier($key);
                return "$cleanKey = :cond_$cleanKey";
            }, array_keys($conditions)));

            $sql = "UPDATE $table SET $set_clause WHERE $condition_clause";
            $stmt = $this->conn->prepare($sql);

            $params = [];
            foreach ($data as $key => $val) {
                $params[":set_$key"] = $val;
            }
            foreach ($conditions as $key => $val) {
                $params[":cond_$key"] = $val;
            }

            $stmt->execute($params);
            return ['status' => 'success', 'message' => 'Updated successfully', 'affected_rows' => $stmt->rowCount()];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function delete($table, $conditions)
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            if (empty($conditions)) {
                return ['status' => 'error', 'message' => 'Delete requires conditions'];
            }

            $condition_clause = implode(" AND ", array_map(function ($key) {
                $cleanKey = $this->sanitizeIdentifier($key);
                return "$cleanKey = :$cleanKey";
            }, array_keys($conditions)));

            $sql = "DELETE FROM $table WHERE $condition_clause";
            $stmt = $this->conn->prepare($sql);

            $stmt->execute($conditions);
            return ['status' => 'success', 'message' => 'Deleted successfully', 'affected_rows' => $stmt->rowCount()];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function query($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['status' => 'success', 'count' => count($rows), 'data' => $rows];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function execute($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return ['status' => 'success', 'affected_rows' => $stmt->rowCount()];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function select($table, $columns = "*", $conditions = [], $options = "")
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            if ($columns !== '*') {
                $cols_arr = explode(',', $columns);
                $columns = implode(', ', array_map([$this, 'sanitizeIdentifier'], array_map('trim', $cols_arr)));
            }

            $sql = "SELECT $columns FROM $table";
            if (!empty($conditions)) {
                $condition_clause = implode(" AND ", array_map(function ($key) {
                    $cleanKey = $this->sanitizeIdentifier($key);
                    return "$cleanKey = :$cleanKey";
                }, array_keys($conditions)));
                $sql .= " WHERE $condition_clause";
            }
            if (!empty($options)) {
                $sql .= " " . $options; 
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($conditions);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['status' => 'success', 'count' => count($rows), 'data' => $rows];
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    public function count($table, $condition_sql = "")
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            $sql = "SELECT COUNT(*) AS count FROM `$table`";
            if (!empty($condition_sql)) {
                $sql .= " WHERE " . $condition_sql;
            }
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ['status' => 'success', 'data' => $result['count'] ?? 0];
        } catch (PDOException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function sum($table, $column, $condition_sql = "")
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            $column = $this->sanitizeIdentifier($column);
            $sql = "SELECT SUM($column) AS total FROM `$table`";
            if (!empty($condition_sql)) {
                $sql .= " WHERE " . $condition_sql;
            }
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ['status' => 'success', 'data' => $result['total'] ?? 0];
        } catch (PDOException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function search($table, $column, $query, $limit = 10)
    {
        try {
            $table = $this->sanitizeIdentifier($table);
            $column = $this->sanitizeIdentifier($column);
            $sql = "SELECT * FROM $table WHERE $column LIKE :query LIMIT :limit";
            $stmt = $this->conn->prepare($sql);
            $searchTerm = "%$query%";
            $stmt->bindParam(':query', $searchTerm);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        } catch (PDOException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    // --- SERVICE OPERATIONS (SMS & EMAIL) ---

    public function getSMSBalance()
    {
        $url = 'https://app.philsms.com/api/v3/balance';
        $headers = [
            "Authorization: Bearer {$this->sms_api_token}",
            "Content-Type: application/json",
            "Accept: application/json"
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        return $result;
    }

    /**
     * sendEmail with Flexible Payload
     * @param array $payload ['to', 'subject', 'message', 'isHTML', 'attachments']
     */
    public function sendemail($payload)
    {
        // Support legacy calls (to, message, subject) by detecting if first param is string
        if (!is_array($payload)) {
            $args = func_get_args();
            $payload = [
                'to' => $args[0] ?? null,
                'message' => $args[1] ?? '',
                'subject' => $args[2] ?? 'No Subject'
            ];
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $this->email_config['host'];
            $mail->SMTPAuth = $this->email_config['auth'];
            $mail->Username = $this->email_config['username'];
            $mail->Password = $this->email_config['password'];
            $mail->SMTPSecure = $this->email_config['secure'];
            $mail->Port = $this->email_config['port'];

            $mail->SMTPOptions = [
                'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]
            ];

            $mail->setFrom($this->email_config['from_email'], $this->email_config['from_name']);
            
            // Handle multiple recipients
            if (is_array($payload['to'])) {
                foreach ($payload['to'] as $email) $mail->addAddress($email);
            } else {
                $mail->addAddress($payload['to']);
            }

            // Optional CC/BCC
            if (isset($payload['cc'])) $mail->addCC($payload['cc']);
            if (isset($payload['bcc'])) $mail->addBCC($payload['bcc']);

            // Attachments
            if (isset($payload['attachments']) && is_array($payload['attachments'])) {
                foreach ($payload['attachments'] as $file) {
                    if (file_exists($file)) $mail->addAttachment($file);
                }
            }

            $mail->isHTML($payload['isHTML'] ?? true);
            $mail->Subject = $payload['subject'];
            $mail->Body = $payload['message'];

            $mail->send();
            return ['status' => 'success', 'message' => 'Email sent successfully.'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Mail Error: ' . $e->getMessage()];
        }
    }

    /**
     * sendSMS with Flexible Payload
     * @param array $payload ['recipient', 'message', 'sender_id']
     */
    public function sendSMS($payload)
    {
        // Support legacy calls
        if (!is_array($payload)) {
            $args = func_get_args();
            $payload = [
                'recipient' => $args[0] ?? null,
                'message' => $args[1] ?? ''
            ];
        }

        $url = 'https://app.philsms.com/api/v3/sms/send';
        $data = [
            'recipient' => $payload['recipient'],
            'sender_id' => $payload['sender_id'] ?? 'PhilSMS',
            'type' => 'plain',
            'message' => $payload['message']
        ];

        $headers = [
            "Authorization: Bearer {$this->sms_api_token}",
            "Content-Type: application/json",
            "Accept: application/json"
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['status' => 'error', 'message' => $error];
        }

        return json_decode($response, true);
    }
}

// --- SECURE API PROXY HANDLER ---
// Only execute if this file is called directly (API mode)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && realpath(__FILE__) == realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Content-Type: application/json');
    
    // CORS (Basic Security)
    if (defined('ALLOWED_ORIGINS') && !in_array('*', ALLOWED_ORIGINS)) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (in_array($origin, ALLOWED_ORIGINS)) {
            header("Access-Control-Allow-Origin: $origin");
        } else {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Origin not allowed']);
            exit;
        }
    } else {
        header("Access-Control-Allow-Origin: *");
    }

    // Input Parsing
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    
    // Support both raw JSON and Form Data for flexibility
    if (!$input) {
        $input = $_POST;
    }

    if (!isset($input['action'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing action']);
        exit;
    }

    $obj = new DBFunctions();

    // Security Check: API Key / Token
    $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? $input['api_key'] ?? '';
    if (!$obj->verifyAuth($providedKey)) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
        exit;
    }

    $action = $input['action'];
    $params = $input['params'] ?? [];

    $allowed_methods = [
        'insert', 'update', 'delete', 'select', 'count', 'sum', 'search',
        'getSMSBalance', 'sendemail', 'sendSMS'
    ];

    if (!in_array($action, $allowed_methods)) {
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        exit;
    }

    try {
        // Use reflection or structured call for better security than call_user_func_array directly
        $result = call_user_func_array([$obj, $action], $params);
        echo json_encode($result);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
