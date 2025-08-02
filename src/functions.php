<?php

function generateVerificationCode() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

function registerEmail($email) {
    $file = __DIR__ . '/registered_emails.txt';
    $emails = file_exists($file) ? file($file, FILE_IGNORE_NEW_LINES) : [];

    if (in_array($email, $emails)) {
        return false; // Already registered
    }

    file_put_contents($file, $email . PHP_EOL, FILE_APPEND);
    return true;
}

function unsubscribeEmail($email) {
    $file = __DIR__ . '/registered_emails.txt';
    if (!file_exists($file)) return false;

    // Send verification code before unsubscribing
    $code = generateVerificationCode();
    $_SESSION['verification_code'] = $code;
    $_SESSION['email'] = $email;

    if (!sendVerificationEmail($email, $code)) {
        return false; // Failed to send verification code
    }

    // Unsubscribe only after verifying code elsewhere (so here we just send code)
    return true;
}

function sendVerificationEmail($email, $code) {
    $subject = "Your Unsubscribe Verification Code";
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: no-reply@example.com\r\n";

    $body = "<p>To confirm your unsubscription, use this verification code:</p>";
    $body .= "<p><strong>{$code}</strong></p>";

    return mail($email, $subject, $body, $headers);
}

function verifyCode($email, $code) {
    if (
        isset($_SESSION['verification_code'], $_SESSION['email']) &&
        $_SESSION['verification_code'] === $code &&
        $_SESSION['email'] === $email
    ) {
        // If code verified, proceed to unsubscribe
        $file = __DIR__ . '/registered_emails.txt';
        $emails = file_exists($file) ? file($file, FILE_IGNORE_NEW_LINES) : [];

        $emails = array_filter($emails, fn($e) => trim($e) !== trim($email));

        file_put_contents($file, implode(PHP_EOL, $emails) . PHP_EOL);
        return true;
    }
    return false;
}

function fetchAndFormatXKCDData() {
    // Step 1: Get the latest comic to know max ID
    $latestJson = @file_get_contents("https://xkcd.com/info.0.json");
    if (!$latestJson) return false;

    $latestData = json_decode($latestJson, true);
    if (!$latestData || !isset($latestData['num'])) return false;

    $maxNum = $latestData['num'];

    // Step 2: Pick a random comic number between 1 and max
    $randomNum = rand(1, $maxNum);

    // Step 3: Fetch that random comic
    $randomJson = @file_get_contents("https://xkcd.com/{$randomNum}/info.0.json");
    if (!$randomJson) return false;

    $comicData = json_decode($randomJson, true);
    if (!$comicData) return false;

    // Step 4: Format the data
    $title = htmlspecialchars($comicData['title']);
    $img = htmlspecialchars($comicData['img']);
    $alt = htmlspecialchars($comicData['alt']);

    return "<h2>{$title}</h2>
            <img src=\"{$img}\" alt=\"{$alt}\" style=\"max-width:100%;\">
            <p>{$alt}</p>";
}

function sendXKCDUpdatesToSubscribers() {
    $file = __DIR__ . '/registered_emails.txt';
    if (!file_exists($file)) return;

    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (empty($emails)) return;

    $comicData = fetchAndFormatXKCDData();
    if (!$comicData) return;

    $subject = "Today's XKCD Comic";
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: no-reply@example.com\r\n";

    $domain = 'http://localhost:8000';
    if (isset($_SERVER['HTTP_HOST']) && !empty($_SERVER['HTTP_HOST'])) {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $domain = $protocol . '://' . $_SERVER['HTTP_HOST'];
    }

    foreach ($emails as $email) {
        $email = trim($email);
        if (empty($email)) continue;

        $unsubscribeLink = $domain . '/unsubscribe.php?email=' . urlencode($email);
        $body = $comicData . "<p><a href=\"$unsubscribeLink\">Unsubscribe</a></p>";

        mail($email, $subject, $body, $headers);
    }
}
