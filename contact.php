<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

// Email address verification
function isEmail($email) {
	return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Strip CR/LF to prevent email header injection
function cleanHeader($value) {
	return trim(str_replace(array("\r", "\n", "%0a", "%0d"), '', $value));
}

if (!defined("PHP_EOL")) define("PHP_EOL", "\r\n");

$name     = isset($_POST['name']) ? cleanHeader(strip_tags($_POST['name'])) : '';
$email    = isset($_POST['email']) ? cleanHeader($_POST['email']) : '';
$comments = isset($_POST['comments']) ? trim($_POST['comments']) : '';
$verify   = isset($_POST['verify']) ? trim($_POST['verify']) : '';
$consent  = isset($_POST['consent']) ? trim($_POST['consent']) : '';

if ($name === '') {
	echo '<div class="error_message">Attention! You must enter your name.</div>';
	exit();
} else if ($email === '' || !isEmail($email)) {
	echo '<div class="error_message">Attention! Please enter a valid email address.</div>';
	exit();
} else if ($comments === '') {
	echo '<div class="error_message">Attention! Please enter your message.</div>';
	exit();
} else if ($verify === '') {
	echo '<div class="error_message">Attention! Please enter the verification number.</div>';
	exit();
} else if ($verify !== '4') {
	echo '<div class="error_message">Attention! The verification number you entered is incorrect.</div>';
	exit();
} else if ($consent !== '1') {
	echo '<div class="error_message">Attention! Please agree to the Terms of Service, Privacy Policy, and Refund Policy.</div>';
	exit();
}

$safeName     = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$safeComments = htmlspecialchars($comments, ENT_QUOTES, 'UTF-8');

// Destination & Hostinger domain sender
$address  = "leads@thewhiteravens.com";
$fromAddr = "leads@thewhiteravens.com";

$e_subject = "New website inquiry from " . $name;

$e_body    = "You have received a new message from The White Ravens website:" . PHP_EOL . PHP_EOL;
$e_body   .= "Name: " . $name . PHP_EOL;
$e_body   .= "Email: " . $email . PHP_EOL . PHP_EOL;
$e_body   .= "Message:" . PHP_EOL . $comments . PHP_EOL;

$msg = wordwrap($e_body, 70);

// Hostinger requires From to match a domain email to pass SPF/DMARC checks
$headers  = "From: The White Ravens <" . $fromAddr . ">" . PHP_EOL;
$headers .= "Reply-To: " . $name . " <" . $email . ">" . PHP_EOL;
$headers .= "MIME-Version: 1.0" . PHP_EOL;
$headers .= "Content-Type: text/plain; charset=utf-8" . PHP_EOL;
$headers .= "Content-Transfer-Encoding: 8bit" . PHP_EOL;
$headers .= "X-Mailer: PHP/" . phpversion() . PHP_EOL;

$sent = @mail($address, $e_subject, $msg, $headers, "-f" . $fromAddr);
if (!$sent) {
	// Fallback without -f flag if host restricts sendmail parameters
	$sent = @mail($address, $e_subject, $msg, $headers);
}

if ($sent) {
	echo "<fieldset>";
	echo "<div id='success_page'>";
	echo "<h3>Email Sent Successfully.</h3>";
	echo "<p>Thank you <strong>" . $safeName . "</strong>, your message has been submitted to The White Ravens.</p>";
	echo "</div>";
	echo "</fieldset>";
} else {
	echo '<div class="error_message">Sorry, we could not send your message right now. Please email us directly at Info@thewhiteravens.com.</div>';
}
