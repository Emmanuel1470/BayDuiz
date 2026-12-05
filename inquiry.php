<?php
/**
 * Receives every public form (contact, vehicle, inspection, financing, import,
 * newsletter). Works with AJAX (JSON reply) and without JavaScript (redirect
 * back with a message).
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect(url('contact.php'));
}

$respond = function (bool $ok, string $message, int $status = 200, array $old = []): never {
    if (is_ajax()) {
        json_response(['ok' => $ok, 'message' => $message], $status);
    }
    flash($ok ? 'success' : 'error', $message);
    if (!$ok && $old) {
        $_SESSION['_old'] = $old;
    }
    redirect(safe_back_url('contact.php'));
};

if (!csrf_valid()) {
    $respond(false, 'Your session expired. Please refresh the page and submit again.', 403);
}

// Spam protection: honeypot + minimum fill time.
$started = (int) ($_POST['form_started'] ?? 0);
if (input('website') !== '' || ($started > 0 && time() - $started < 3)) {
    $respond(true, 'Thank you. We will contact you shortly.');
}

$typeMap = array_combine(array_map('strtolower', inquiry_types()), inquiry_types());
$type = $typeMap[strtolower(input('form_type', 'General', 30))] ?? 'General';

// Rate limit: 6 submissions per 10 minutes per IP.
$recent = (int) q_val('SELECT COUNT(*) FROM inquiries WHERE ip_address = ? AND created_at > ?', [client_ip(), date('Y-m-d H:i:s', time() - 600)]);
if ($recent >= 6) {
    $respond(false, 'You have sent several messages in a short time. Please wait a few minutes or call us directly on ' . setting('phone') . '.', 429);
}

$name = input('name', '', 120);
$email = mb_strtolower(input('email', '', 190));
$phone = input('phone', '', 40);
$message = input('message', '', 5000);

$errors = [];
if ($type !== 'Newsletter') {
    if (mb_strlen($name) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if ($phone === '' || !preg_match('/^[\d\s()+\-.]{7,40}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($message === '' && $type !== 'Inspection') {
        $errors[] = 'Please enter a message.';
    }
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (preg_match_all('#https?://#i', $message) > 3) {
    $errors[] = 'Please remove some of the links from your message.';
}

// Type-specific extra fields (whitelisted).
$extraFields = [
    'subject' => 'Subject', 'interest' => 'Interested in', 'preferred_date' => 'Preferred inspection date',
    'preferred_vehicle' => 'Preferred vehicle', 'budget' => 'Budget range', 'origin_country' => 'Origin country',
    'income' => 'Monthly income range', 'down_payment' => 'Planned down payment', 'tenor' => 'Preferred tenor',
];
$meta = [];
foreach ($extraFields as $field => $label) {
    $val = input($field, '', 190);
    if ($val !== '') {
        $meta[$label] = $val;
    }
}
if ($type === 'Inspection' && empty($meta['Preferred inspection date'])) {
    $errors[] = 'Please choose a preferred inspection date.';
}

if ($errors) {
    $respond(false, implode(' ', $errors), 422, ['name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message]);
}

// Newsletter: avoid duplicate subscriptions.
if ($type === 'Newsletter' && q_val("SELECT id FROM inquiries WHERE inquiry_type = 'Newsletter' AND email = ?", [$email])) {
    $respond(true, 'You are already subscribed. Thank you!');
}

$vehicleId = input_int('vehicle_id', 0);
$vehicle = $vehicleId > 0 ? q_one('SELECT id, title, price FROM vehicles WHERE id = ?', [$vehicleId]) : null;

q('INSERT INTO inquiries (inquiry_type, vehicle_id, vehicle_title, name, email, phone, message, meta, source_page, ip_address, user_agent)
   VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
    $type, $vehicle['id'] ?? null, $vehicle['title'] ?? '', $name, $email, $phone, $message,
    $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
    mb_substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 255), client_ip(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
]);
$inquiryId = (int) db()->lastInsertId();
unset($_SESSION['_old']);

// Email notification to the business (best effort — never blocks the visitor).
$notify = setting('notify_email');
if ($notify !== '' && filter_var($notify, FILTER_VALIDATE_EMAIL) && function_exists('mail')) {
    $host = parse_url(site_url(), PHP_URL_HOST) ?: 'localhost';
    $lines = ["New {$type} inquiry on " . setting('site_name'), '', "Name: {$name}", "Email: {$email}", "Phone: {$phone}"];
    if ($vehicle) {
        $lines[] = 'Vehicle: ' . $vehicle['title'] . ' (' . money($vehicle['price']) . ')';
    }
    foreach ($meta as $k => $v) {
        $lines[] = "{$k}: {$v}";
    }
    $lines[] = '';
    $lines[] = $message;
    $lines[] = '';
    $lines[] = 'Open in admin: ' . abs_url('admin/inquiry-view.php?id=' . $inquiryId);
    $subject = '=?UTF-8?B?' . base64_encode("[{$type}] New inquiry" . ($name ? " from {$name}" : '')) . '?=';
    $headers = "From: " . setting('site_name') . " <no-reply@{$host}>\r\nContent-Type: text/plain; charset=UTF-8";
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $headers .= "\r\nReply-To: {$email}";
    }
    @mail($notify, $subject, implode("\n", $lines), $headers);
}

$respond(true, $type === 'Newsletter'
    ? 'Subscribed. You will receive premium inventory alerts from ' . setting('site_name') . '.'
    : 'Received. ' . setting('site_name') . ' will contact you shortly.');
