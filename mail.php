<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: mail.php");
    exit;
}

if (isset($_POST['save_config'])) {
    $_SESSION['imap'] = $_POST['imap'];
    $_SESSION['smtp'] = $_POST['smtp'];
    $_SESSION['email'] = $_POST['email'];
    $_SESSION['password'] = $_POST['password'];
}

function configured() {
    return isset($_SESSION['imap'], $_SESSION['smtp'], $_SESSION['email'], $_SESSION['password']);
}

function inbox() {
    if (!configured()) return null;

    $mbox = @imap_open(
        $_SESSION['imap'],
        $_SESSION['email'],
        $_SESSION['password']
    );

    return $mbox ?: null;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Mail</title>
    <style>
        body { font-family: sans-serif; font-size: 14px; }
        input, textarea { width: 100%; margin: 4px 0; }
        .box { border: 1px solid #000; padding: 5px; margin: 5px 0; }
        a { text-decoration: none; color: blue; }
    </style>
</head>
<body>

<h2>Mail</h2>

<?php if (!configured()): ?>

<h3>Setup</h3>

<form method="POST">
    IMAP Server:<br>
    <input name="imap"><br>

    SMTP Server:<br>
    <input name="smtp"><br>

    Email:<br>
    <input name="email"><br>

    Password:<br>
    <input type="password" name="password"><br>

    <input type="submit" name="save_config" value="Save">
</form>

<?php else: ?>

<p>
Logged in as <b><?= htmlspecialchars($_SESSION['email']) ?></b>
</p>

<a href="?logout=1">Logout</a>

<hr>

<h3>Send</h3>

<form method="POST">
    <input type="hidden" name="send" value="1">

    To:<br>
    <input name="to"><br>

    Subject:<br>
    <input name="subject"><br>

    Message:<br>
    <textarea name="message" rows="5"></textarea><br>

    <input type="submit" value="Send">
</form>

<?php
if (isset($_POST['send'])) {

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $_SESSION['smtp'];
        $mail->SMTPAuth = true;
        $mail->Username = $_SESSION['email'];
        $mail->Password = $_SESSION['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;

        $mail->setFrom($_SESSION['email']);
        $mail->addAddress($_POST['to']);
        $mail->Subject = $_POST['subject'];
        $mail->Body = $_POST['message'];

        $mail->send();
        echo "<p>Sent successfully</p>";
    } catch (Exception $e) {
        echo "<p>Send failed: {$mail->ErrorInfo}</p>";
    }
}
?>

<hr>

<?php
$mbox = inbox();

if (isset($_GET['view']) && $mbox) {

    $id = (int)$_GET['view'];

    $body = imap_fetchbody($mbox, $id, 1);
    $header = imap_headerinfo($mbox, $id);

    $from = $header->fromaddress ?? "Unknown";
    $subject = $header->subject ?? "(No subject)";

    echo "<h3>Message</h3>";
    echo "<div class='box'>";
    echo "<b>From:</b> " . htmlspecialchars($from) . "<br>";
    echo "<b>Subject:</b> " . htmlspecialchars($subject) . "<br><br>";
    echo nl2br(htmlspecialchars($body));
    echo "</div>";

    echo "<p><a href='mail.php'>Back</a></p>";

    imap_close($mbox);
    exit;
}
?>

<h3>Inbox</h3>

<?php
if (!$mbox) {
    echo "<p>IMAP connection failed: " . imap_last_error() . "</p>";
} else {

    $emails = imap_search($mbox, 'ALL');

    if ($emails) {
        rsort($emails);

        foreach (array_slice($emails, 0, 10) as $id) {

            $h = imap_headerinfo($mbox, $id);

            $from = $h->fromaddress ?? "Unknown";
            $subject = $h->subject ?? "(No subject)";

            echo "<div class='box'>";
            echo "<b>From:</b> " . htmlspecialchars($from) . "<br>";
            echo "<b>Subject:</b> <a href='?view=$id'>" . htmlspecialchars($subject) . "</a>";
            echo "</div>";
        }
    } else {
        echo "<p>No emails found</p>";
    }

    imap_close($mbox);
}
?>

<?php endif; ?>

</body>
</html>
