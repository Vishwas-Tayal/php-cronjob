<?php
session_start();
require_once 'functions.php';

// STEP 1: Send the code
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['email'])) {
    $email = trim($_GET['email']);

    // Store email in session
    $_SESSION['email'] = $email;

    // Generate & store code in session
    $code = generateVerificationCode();
    $_SESSION['verification_code'] = $code;

    // Send code to email
    sendVerificationEmail($email, $code);

    echo "<p>Verification code sent to <strong>{$email}</strong>. Please enter the code below to unsubscribe.</p>";
}

// STEP 2: Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredCode = trim($_POST['code'] ?? '');
    $sessionCode = $_SESSION['verification_code'] ?? '';
    $sessionEmail = $_SESSION['email'] ?? '';

    // DEBUG (optional): Uncomment this to check what’s happening
    // echo "Entered: $enteredCode, Expected: $sessionCode, Email: $sessionEmail";

    if ($enteredCode === $sessionCode && !empty($sessionEmail)) {
        unsubscribeEmail($sessionEmail);
        echo "<p><strong>Unsubscribed successfully!</strong></p>";

        // Clear session
        session_unset();
        session_destroy();
    } else {
        echo "<p style='color:red;'>Invalid verification code.</p>";
    }
}
?>

<!-- STEP 3: Input Form -->
<!DOCTYPE html>
<html>
<head>
    <title>Unsubscribe Verification</title>
</head>
<body>
    <form method="post">
        <label for="code">Verification Code:</label>
        <input type="text" name="code" id="code" required>
        <button type="submit">Unsubscribe</button>
    </form>
</body>
</html>
