<?php
// mail_sender: intenta usar PHPMailer si está presente en libs/phpmailer, sino usa mail() con adjunto básico
// Cargar configuración global (config.php) para que las variables $MAIL_* estén disponibles en el scope global
$cfgPathGlobal = __DIR__ . '/../config.php';
if (file_exists($cfgPathGlobal)) {
    include_once $cfgPathGlobal;
}
function send_invoice_email($to, $subject, $body, $attachmentPath = null, $from = null) {
    $from = $from ?? 'noreply@bikestore.local';
    // intentar PHPMailer desde vendor/autoload.php o libs/phpmailer
    $vendorAutoload = __DIR__ . '/../vendor/autoload.php';
    $libPhpMailer = __DIR__ . '/phpmailer/src/PHPMailer.php';
    if (file_exists($vendorAutoload)) {
        require_once $vendorAutoload;
    } elseif (file_exists($libPhpMailer)) {
        require_once $libPhpMailer;
        // intentar incluir dependencias relativas si existen
        $smtpPath = __DIR__ . '/phpmailer/src/SMTP.php';
        $excPath = __DIR__ . '/phpmailer/src/Exception.php';
        if (file_exists($smtpPath)) require_once $smtpPath;
        if (file_exists($excPath)) require_once $excPath;
    }

    // usar PHPMailer si está disponible
    $phpMailerClass = '\\PHPMailer\\PHPMailer\\PHPMailer';
    if (class_exists($phpMailerClass)) {
        $cfg = [];
        $cfgPath = __DIR__ . '/../config.php';
        if (file_exists($cfgPath)) {
            $maybe = include $cfgPath; // devuelve BASE_URL normalmente
            // intentar obtener variables globales definidas en config.php
            // ATENCIÓN: config.php defines $MAIL_HOST, etc. available in global scope when included
        }
        // leer variables de configuración si existen
        $MAIL_HOST = $MAIL_USER = $MAIL_PASS = $MAIL_PORT = $MAIL_FROM = null;
        if (isset($GLOBALS['MAIL_HOST'])) $MAIL_HOST = $GLOBALS['MAIL_HOST'];
        if (isset($GLOBALS['MAIL_USER'])) $MAIL_USER = $GLOBALS['MAIL_USER'];
        if (isset($GLOBALS['MAIL_PASS'])) $MAIL_PASS = $GLOBALS['MAIL_PASS'];
        if (isset($GLOBALS['MAIL_PORT'])) $MAIL_PORT = $GLOBALS['MAIL_PORT'];
        if (isset($GLOBALS['MAIL_FROM'])) $MAIL_FROM = $GLOBALS['MAIL_FROM'];

        // limpiar último error
        $GLOBALS['MAIL_LAST_ERROR'] = null;
        $mail = new $phpMailerClass(true);
        try {
            // Mostrar debug SMTP solo en CLI. En entorno web desactivar para no romper respuestas JSON.
            if (php_sapi_name() === 'cli') {
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = 'echo';
            } else {
                $mail->SMTPDebug = 0;
                $mail->Debugoutput = 'error_log';
            }
            if (!empty($MAIL_HOST)) {
                // configurar SMTP (soporta servidores sin auth como smtp4dev)
                $mail->isSMTP();
                $mail->Host = $MAIL_HOST;
                $mail->Port = !empty($MAIL_PORT) ? $MAIL_PORT : 25;
                if (!empty($MAIL_USER) && !empty($MAIL_PASS)) {
                    $mail->SMTPAuth = true;
                    $mail->Username = $MAIL_USER;
                        $mail->Password = $MAIL_PASS;
                        // Usar cifrado definido en config, por defecto 'tls' si no está definido
                        $secure = isset($GLOBALS['MAIL_SECURE']) ? $GLOBALS['MAIL_SECURE'] : 'tls';
                        if (!empty($secure) && strtolower($secure) !== 'none') $mail->SMTPSecure = $secure;
                } else {
                    // sin autenticación (desarrollo local como smtp4dev)
                    $mail->SMTPAuth = false;
                    $mail->SMTPAutoTLS = false;
                }
            } else {
                $mail->isMail();
            }
                // establecer From con nombre si está presente. Asegurar un from válido por defecto.
                $fromAddr = isset($MAIL_FROM) ? trim($MAIL_FROM) : null;
                if (empty($fromAddr)) $fromAddr = trim($from ?? 'noreply@localhost');
                $fromName = isset($GLOBALS['MAIL_FROM_NAME']) ? $GLOBALS['MAIL_FROM_NAME'] : null;
                if (!empty($fromName)) $mail->setFrom($fromAddr, $fromName);
                else $mail->setFrom($fromAddr);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->isHTML(false);
            if ($attachmentPath && file_exists($attachmentPath)) {
                $mail->addAttachment($attachmentPath);
            }
            $sent = $mail->send();
            if (!$sent) {
                $GLOBALS['MAIL_LAST_ERROR'] = !empty($mail->ErrorInfo) ? $mail->ErrorInfo : 'Unknown PHPMailer error';
            } else {
                $GLOBALS['MAIL_LAST_ERROR'] = null;
            }
            if (php_sapi_name() === 'cli') {
                echo "PHPMailer: send() returned: " . ($sent ? 'true' : 'false') . "\n";
                if (!$sent) echo "PHPMailer ErrorInfo: " . $mail->ErrorInfo . "\n";
            }
            return $sent;
        } catch (Exception $e) {
            // Registrar error para depuración
            error_log('PHPMailer error: ' . $e->getMessage());
            // almacenar último error
            $GLOBALS['MAIL_LAST_ERROR'] = $e->getMessage();
            // también devolver mensaje en caso de ejecución CLI
            if (php_sapi_name() === 'cli') {
                echo "PHPMailer exception: " . $e->getMessage() . "\n";
                if (isset($mail) && !empty($mail->ErrorInfo)) echo "PHPMailer ErrorInfo: " . $mail->ErrorInfo . "\n";
            }
            return false;
        }
    }

    // Fallback simple usando mail() con attachment multipart
    if ($attachmentPath && file_exists($attachmentPath)) {
        $filename = basename($attachmentPath);
        $filedata = chunk_split(base64_encode(file_get_contents($attachmentPath)));
        $boundary = md5(time());
        $headers = "From: " . $from . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/mixed; boundary=\"" . $boundary . "\"\r\n";

        $message = "--" . $boundary . "\r\n";
        $message .= "Content-Type: text/plain; charset=ISO-8859-1\r\n";
        $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $message .= $body . "\r\n\r\n";

        $message .= "--" . $boundary . "\r\n";
        $message .= "Content-Type: application/octet-stream; name=\"" . $filename . "\"\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= "Content-Disposition: attachment; filename=\"" . $filename . "\"\r\n\r\n";
        $message .= $filedata . "\r\n\r\n";
        $message .= "--" . $boundary . "--";

        $ok = mail($to, $subject, $message, $headers);
        if (!$ok) $GLOBALS['MAIL_LAST_ERROR'] = 'mail() returned false';
        else $GLOBALS['MAIL_LAST_ERROR'] = null;
        return $ok;
    }

    // Sin adjunto
    $headers = 'From: ' . $from . "\r\n" . 'Reply-To: ' . $from . "\r\n";
    $ok = mail($to, $subject, $body, $headers);
    if (!$ok) $GLOBALS['MAIL_LAST_ERROR'] = 'mail() returned false';
    else $GLOBALS['MAIL_LAST_ERROR'] = null;
    return $ok;
}

?>
