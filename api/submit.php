<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);


$required = ['firstName', 'lastName', 'email', 'phone'];
foreach ($required as $field) {
    if (!isset($input[$field]) || trim($input[$field]) === '') {
        http_response_code(400);
        echo json_encode(['error' => ucfirst($field) . ' is required']);
        exit();
    }
}


if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email format']);
    exit();
}


$firstName = trim($input['firstName']);
$lastName  = trim($input['lastName']);
$email      = trim($input['email']);
$phone      = trim($input['phone']);
$message    = isset($input['message']) ? trim($input['message']) : null;


$host = 'localhost';
$db   = 'naxum_connect';     
$user = 'root';       
$pass = '';      
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Check for duplicate email
    $stmt = $pdo->prepare("SELECT id FROM connect_requests WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already submitted']);
        exit();
    }

   
    $sql = "INSERT INTO connect_requests (first_name, last_name, email, phone, message) 
            VALUES (?, ?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$firstName, $lastName, $email, $phone, $message]);

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Form submitted successfully!']);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save data']);
}
?>