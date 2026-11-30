<?php

session_start();

require_once "db.php";
require_once "auth.php";

requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

if (!hash_equals(
    $_SESSION["csrf_token"] ?? "",
    $_POST["csrf_token"] ?? ""
)) {
    http_response_code(403);
    exit("Invalid request token.");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php#listings");
    exit;
}

try {

    $stmt = $pdo->prepare(
        "UPDATE listings
         SET status = 'Reunited'
         WHERE id = :id"
    );

    $stmt->execute([
        ":id" => $id
    ]);

    header("Location: index.php?success=1#listings");
    exit;

} catch (PDOException $e) {

    error_log("Mark reunited error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to update listing. Please try again.");

}