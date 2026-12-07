<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

// 1. Pobieramy aktualny status rejestracji numerów z Asteriska (PJSIP)
$asterisk_output = shell_exec('asterisk -rx "pjsip show endpoints"');

// 2. Łączymy się z lokalną bazą danych FreePBX (MariaDB/MySQL)
// Domyślnie na serwerze lokalnym FreePBX użytkownik root nie wymaga hasła przez socket,
// lub dane logowania znajdziesz w pliku /etc/freepbx.conf
$mysqli = new mysqli("192.168.0.122", "freepbxuser", "QeFWxD8E8fJ7", "asterisk");

if ($mysqli->connect_error) {
    echo json_encode(["error" => "Błąd połączenia z bazą FreePBX"]);
    exit;
}

$mysqli->set_charset("utf8mb4");

// Pobieramy numery (extension) oraz nazwy (name) z tabeli users
$result = $mysqli->query("SELECT extension, name FROM users ORDER BY extension ASC");

$users = [];

while ($row = $result->fetch_assoc()) {
    $ext = $row['extension'];
    $name = $row['name'];
    
    // Sprawdzamy, czy numer jest zarejestrowany (nie ma statusu Unavailable)
    // W PJSIP aktywny endpoint ma status "Not in use" lub "In use"
    $is_active = false;
    if (preg_match("/Endpoint:\s+" . preg_quote($ext, '/') . "\/.*?(Not in use|In use)/i", $asterisk_output)) {
        $is_active = true;
    }

    $users[] = [
        "numer" => $ext,
        "nazwa" => $name,
        "status" => $is_active ? "Aktywny" : "Wyłączony"
    ];
}

$mysqli->close();
echo json_encode($users);
?>