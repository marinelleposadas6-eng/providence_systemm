<?php

function sendProgramOfficerLoginCode($email) {
    $email = trim((string)$email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'Enter a valid email address.',
        ];
    }

    $from = trim((string)ini_get('sendmail_from'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'Email delivery is not configured. Ask the administrator to configure the Gmail sender in XAMPP.',
        ];
    }

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $subject = 'Providence Program Officer sign-in code';
    $body = "Your sign-in verification code is: $code\r\n\r\n"
        . "This code expires in 5 minutes. If you did not request it, you can ignore this email.";
    $headers = [
        'From: Providence System <' . $from . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    if (!mail($email, $subject, $body, implode("\r\n", $headers))) {
        return [
            'success' => false,
            'message' => 'The verification email could not be sent. Ask the administrator to check Gmail mail delivery.',
        ];
    }

    $_SESSION['email_login_pending']['email'] = $email;
    $_SESSION['email_login_pending']['code_hash'] = password_hash($code, PASSWORD_DEFAULT);
    $_SESSION['email_login_pending']['code_expires_at'] = time() + 300;
    $_SESSION['email_login_pending']['attempts'] = 0;

    return ['success' => true, 'message' => ''];
}

function beginProgramOfficerEmailLogin($user, $destination) {
    if (!in_array($destination, ['common', 'program_officer'], true)) {
        throw new InvalidArgumentException('Unsupported login destination.');
    }

    session_regenerate_id(true);
    $_SESSION = [
        '_last_regenerated' => time(),
        'email_login_pending' => [
            'user_id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'destination' => $destination,
            'started_at' => time(),
            'email' => '',
            'code_hash' => '',
            'code_expires_at' => 0,
            'attempts' => 0,
        ],
        'email_login_csrf' => bin2hex(random_bytes(32)),
    ];

    $email = trim((string)($user['login_email'] ?? ''));
    if ($email === '') {
        return ['success' => true, 'message' => ''];
    }

    $result = sendProgramOfficerLoginCode($email);
    if (!$result['success']) {
        unset($_SESSION['email_login_pending'], $_SESSION['email_login_csrf']);
    }
    return $result;
}
