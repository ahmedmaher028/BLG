
<?php

// to test go http://localhost/BLG/test-mail.php

require_once 'includes/mailer.php';

$result = send_email(
    'kogagoc395@jcaton.com',
    'Adam Eslam',
    'Blog System Email Test',
    '<h1>Email is working!</h1><p>PHPMailer is connected to Gmail SMTP.</p>'
);

if ($result) {
    echo 'Email sent successfully!';
} else {
    echo 'Email could not be sent. Check your PHP error log.';
}
