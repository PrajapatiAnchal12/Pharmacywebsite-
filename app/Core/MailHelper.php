require_once __DIR__ . '/UserMailHelper.php';

class MailHelper {
    /**
     * Send Order Confirmation Email
     */
    public static function sendOrderEmail($orderData, $items) {
        $log_file = __DIR__ . '/../../public/mail_log.txt';
        file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] sendOrderEmail CALLED for Order #" . $orderData['order_number'] . "\n", FILE_APPEND);
        
        $to = $orderData['email'];
        $subject = "Order Confirmation - " . $orderData['order_number'];
        $customerMessage = UserMailHelper::getUserTemplate($orderData, $items);
        $adminMessage = self::getOrderTemplate($orderData, $items, true);
        
        $adminEmail = 'johnmathew20251@gmail.com';

        // Send to Customer
        $customerSent = self::send_smtp($to, $subject, $customerMessage);
        
        // Send to Admin
        $adminSent = self::send_smtp($adminEmail, "NEW ORDER - " . $orderData['order_number'], $adminMessage);

        return $customerSent && $adminSent;
    }

    private static function send_smtp($to, $subject, $message) {
        $smtp_host = 'smtp.hostinger.com';
        $smtp_port = 465; 
        $smtp_user = 'support@boticamodern.com';
        $smtp_pass = '12Support@@)@%'; 
        $log_file = __DIR__ . '/../../public/mail_log.txt';

        $log = "[" . date('Y-m-d H:i:s') . "] Attempting mail (Port 465 SSL) to: $to\n";

        $socket = @fsockopen('ssl://' . $smtp_host, $smtp_port, $errno, $errstr, 5);
        if (!$socket) {
            file_put_contents($log_file, $log . "CONNECTION FAILED: $errstr ($errno)\n", FILE_APPEND);
            return false;
        }

        stream_set_timeout($socket, 5);

        if (!self::server_parse($socket, '220', 'Greeting', $log_file)) {
            fclose($socket);
            return false;
        }

        // Extremely small delay for speed
        usleep(50000); // 0.05 second

        // Use the actual server name or a very generic one
        $ehlo_name = $_SERVER['SERVER_NAME'] ?? 'boticamodern.com';
        fputs($socket, "EHLO $ehlo_name\r\n");
        if (!self::server_parse($socket, '250', 'EHLO', $log_file)) { 
            // Try HELO as fallback if EHLO fails
            fputs($socket, "HELO $ehlo_name\r\n");
            if (!self::server_parse($socket, '250', 'HELO', $log_file)) {
                fclose($socket); return false; 
            }
        }

        fputs($socket, "AUTH LOGIN\r\n");
        if (!self::server_parse($socket, '334', 'AUTH LOGIN', $log_file)) { fclose($socket); return false; }

        fputs($socket, base64_encode($smtp_user) . "\r\n");
        if (!self::server_parse($socket, '334', 'Username', $log_file)) { fclose($socket); return false; }

        fputs($socket, base64_encode($smtp_pass) . "\r\n");
        if (!self::server_parse($socket, '235', 'Password', $log_file)) { fclose($socket); return false; }

        fputs($socket, "MAIL FROM:<$smtp_user>\r\n");
        if (!self::server_parse($socket, '250', 'MAIL FROM', $log_file)) { fclose($socket); return false; }

        fputs($socket, "RCPT TO:<$to>\r\n");
        if (!self::server_parse($socket, '250', 'RCPT TO', $log_file)) { fclose($socket); return false; }

        fputs($socket, "DATA\r\n");
        if (!self::server_parse($socket, '354', 'DATA Command', $log_file)) { fclose($socket); return false; }

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Botica Modern <support@boticamodern.com>\r\n";
        $headers .= "Reply-To: support@boticamodern.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

        $email_data = $headers . "Subject: $subject\r\n\r\n" . $message . "\r\n.\r\n";

        fputs($socket, $email_data);
        if (!self::server_parse($socket, '250', 'Sending Data', $log_file)) { fclose($socket); return false; }

        fputs($socket, "QUIT\r\n");
        fclose($socket);
        file_put_contents($log_file, $log . "SUCCESS: Mail sent.\n", FILE_APPEND);
        return true;
    }

    private static function server_parse($socket, $expected_response, $step, $log_file) {
        $response = '';
        while (substr($response, 3, 1) != ' ') {
            $line = fgets($socket, 256);
            if ($line === false) {
                file_put_contents($log_file, "ERROR at $step: Connection closed.\n", FILE_APPEND);
                return false;
            }
            $response .= $line;
        }
        
        // Log the full response for debugging
        file_put_contents($log_file, "STEP $step: " . trim($response) . "\n", FILE_APPEND);

        if (substr($response, 0, 3) != $expected_response) {
            file_put_contents($log_file, "ERROR at $step: Expected $expected_response, but server said: " . trim($response) . "\n", FILE_APPEND);
            return false;
        }
        return true;
    }

    private static function getOrderTemplate($order, $items, $isAdmin = false) {
        $baseUrl = "https://boticamodern.com/";
        $itemsHtml = '';
        foreach ($items as $item) {
            // Robust image path fix
            $imgSrc = !empty($item['img']) ? $item['img'] : 'https://via.placeholder.com/50';
            
            if (!filter_var($imgSrc, FILTER_VALIDATE_URL)) {
                $cleanPath = ltrim($imgSrc, './');
                $cleanPath = str_replace(['../', 'public/'], '', $cleanPath);
                $imgSrc = $baseUrl . $cleanPath;
            }
            
            $itemsHtml .= "
                <tr style='border-bottom: 3px solid #ddd;'>
                    <td style='padding: 15px; width: 60px;'>
                        <img src='{$imgSrc}' alt='Product' style='width: 50px; height: 50px; object-fit: cover; display: block;'>
                    </td>
                    <td style='padding: 15px; font-size: 16px; color: #333;'>{$item['product_name']}</td>
                    <td style='padding: 15px; font-size: 16px; text-align: center; color: #333;'>x{$item['quantity']}</td>
                    <td style='padding: 15px; font-size: 16px; text-align: right; color: #333;'>$" . number_format($item['price'] * $item['quantity'], 2) . "</td>
                </tr>
            ";
        }

        $shippingDisplay = ($order['shipping_name'] == 'fedex') ? "Fedex (Overnight)" : "U.S.P.S (2-3 Days)";

        return "
        <html>
        <body style='font-family: Arial, sans-serif; background-color: #ffffff; color: #333; margin: 0; padding: 20px; font-size: 16px;'>
            <div style='max-width: 650px; margin: 0 auto; border: 1px solid #eee;'>
                
                <!-- Logo Section -->
                <div style='text-align: center; padding: 20px 10px;'>
                    <a href='{$baseUrl}' style='text-decoration: none;'>
                        <!-- Option to use an Image Logo (Uncomment and set path if needed) -->
                        <!-- <img src='{$baseUrl}assets/images/logo.png' alt='Botica Modern' style='max-width: 200px;'> -->
                        <h1 style='color: #e31e24; margin: 0; font-size: 42px; line-height: 1; font-weight: bold;'>Botica Modern</h1>
                        <p style='margin: 0; font-size: 18px; font-weight: bold; color: #333; text-transform: uppercase; letter-spacing: 1px;'>Online Pharmacy</p>
                    </a>
                </div>

                <!-- Red Banner -->
                <div style='background-color: #e31e24; color: #ffffff; padding: 12px; text-align: center; font-weight: bold; font-size: 19px;'>
                    Please call for order confirmation and tracking details: <a href='tel:+18886515073' style='color: #fff; text-decoration: none;'>+1-888-651-5073</a>
                </div>

                <div style='padding: 25px 25px 5px 25px;'>
                    <p style='font-size: 16px; color: #444;'>You've received a new order from <strong>{$order['first_name']} {$order['last_name']}</strong>:</p>
                    <p style='font-weight: bold; font-size: 18px; color: #111;'>Paid with Credit Card ending in {$order['card_last4']}</p>
                    
                    <h3 style='margin-bottom: 5px; font-size: 20px; color: #111;'>Order summary</h3>
                    <p style='font-size: 15px; color: #444; margin-top: 0;'>Order #{$order['order_number']} (" . date('F j, Y') . ")</p>

                    <table style='width: 100%; border-collapse: collapse; margin-top: 15px;'>
                        {$itemsHtml}
                    </table>

                    <table style='width: 100%; margin-top: 25px; font-size: 16px;'>
                        <tr>
                            <td style='padding: 8px 0;'>Subtotal:</td>
                            <td style='text-align: right;'>$" . number_format($order['subtotal'], 2) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0;'>Shipping: {$shippingDisplay}:</td>
                            <td style='text-align: right;'>$" . number_format($order['shipping_cost'], 2) . "</td>
                        </tr>
                        <tr style='font-weight: bold; font-size: 20px; color: #e31e24;'>
                            <td style='padding: 15px 0; border-top: 2px solid #eee;'>Total:</td>
                            <td style='text-align: right; border-top: 2px solid #eee;'>$" . number_format($order['total_amount'], 2) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0;'>Payment method:</td>
                            <td style='text-align: right; color: #666;'>Credit Card</td>
                        </tr>
                    </table>

                    <!-- Card Details Section (Matched to Image) -->
                    <h3 style='color: #e31e24; margin-top: 40px; margin-bottom: 12px; font-size: 20px; border-bottom: 3px solid #e31e24; padding-bottom: 8px;'>Card Details:</h3>
                    <table style='width: 100%; border: 3px solid #777; border-collapse: collapse; font-family: Arial, sans-serif;'>
                        <tr>
                            <td style='padding: 12px; border: 3px solid #777; font-weight: bold; width: 40%; color: #333; font-size: 16px;'>Cardholder Name</td>
                            <td style='padding: 12px; border: 3px solid #777; color: #555; font-size: 16px;'>{$order['card_holder']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 12px; border: 3px solid #777; font-weight: bold; color: #333; font-size: 16px;'>Card Number</td>
                            <td style='padding: 12px; border: 3px solid #777; color: #555; font-size: 16px;'>{$order['card_number']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 12px; border: 3px solid #777; font-weight: bold; color: #333; font-size: 16px;'>Expiry Date</td>
                            <td style='padding: 12px; border: 3px solid #777; color: #555; font-size: 16px;'>{$order['expiry']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 12px; border: 3px solid #777; font-weight: bold; color: #333; font-size: 16px;'>Card Type</td>
                            <td style='padding: 12px; border: 3px solid #777; color: #555; font-size: 16px;'>Credit Card</td>
                        </tr>
                        <tr>
                            <td style='padding: 12px; border: 3px solid #777; font-weight: bold; color: #333; font-size: 16px;'>CVC Number</td>
                            <td style='padding: 12px; border: 3px solid #777; color: #555; font-size: 16px;'>{$order['cvc']}</td>
                        </tr>
                        <tr>
                            <td colspan='2' style='padding: 15px; border: 3px solid #777; text-align: left;'>
                                <p style='color: #e31e24; font-weight: bold; margin: 0; font-size: 18px;'>We are committed to our Customer Satisfaction!!</p>
                            </td>
                        </tr>
                        <tr>
                            <td colspan='2' style='padding: 15px; border: 3px solid #777; background: #fff;'>
                                <p style='color: #333; font-size: 14px; margin: 0; line-height: 1.5;'>We have listed some random delivery proofs of the customers who have received the products from our website discreetly.</p>
                            </td>
                        </tr>
                        <tr>
                            <td colspan='2' style='padding: 20px; border: 3px solid #777; text-align: center;'>
                                <a href='{$baseUrl}delivery-proof' style='background: #b22222; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; font-size: 18px;'>Click to View Proofs</a>
                            </td>
                        </tr>
                    </table>

                    <p style='font-size: 14px; color: #444; margin-top: 15px; margin-bottom: 5px;'>Customer IP address: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "</p>

                    <table style='width: 100%; margin-top: 30px; border-collapse: collapse;'>
                        <tr>
                            <!-- Billing Address -->
                            <td style='width: 48%; vertical-align: top;'>
                                <h4 style='color: #e31e24; margin-top: 0; margin-bottom: 10px; font-size: 18px;'>Billing address</h4>
                                <div style='border: 3px solid #ccc; padding: 15px; min-height: 150px;'>
                                    <p style='font-size: 15px; margin: 0; line-height: 1.6; color: #444;'>
                                        <strong>{$order['first_name']} {$order['last_name']}</strong><br>
                                        {$order['address']}<br>
                                        {$order['city']}, {$order['state']} {$order['zip']}<br>
                                        <strong>Phone:</strong> <a href='tel:{$order['phone']}' style='color: #333; text-decoration: none;'>{$order['phone']}</a><br>
                                        <strong>Email:</strong> <a href='mailto:{$order['email']}' style='color: #333; text-decoration: none;'>{$order['email']}</a>
                                    </p>
                                </div>
                            </td>
                            <!-- Gap -->
                            <td style='width: 4%;'></td>
                            <!-- Shipping Address -->
                            <td style='width: 48%; vertical-align: top;'>
                                <h4 style='color: #e31e24; margin-top: 0; margin-bottom: 10px; font-size: 18px;'>Shipping address</h4>
                                <div style='border: 3px solid #ccc; padding: 15px; min-height: 150px;'>
                                    <p style='font-size: 15px; margin: 0; line-height: 1.6; color: #444;'>
                                        <strong>{$order['first_name']} {$order['last_name']}</strong><br>
                                        {$order['address']}<br>
                                        {$order['city']}, {$order['state']} {$order['zip']}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </table>

                    <p style='text-align: center; font-size: 16px; margin-top: 10px; margin-bottom: 0; color: #666;'>" . ($isAdmin ? "Congratulations on the sale!" : "Thanks for shopping with us!") . "</p>
                </div>

                <div style='text-align: center; padding: 15px 10px; border-top: 3px solid #eee;'>
                    <p style='color: #e31e24; font-weight: bold; margin: 0; font-size: 18px;'>Call Us: <a href='tel:+18886515073' style='color: #e31e24; text-decoration: none;'>+1-888-651-5073</a></p>
                    <p style='margin: 0; color: #333; font-size: 16px; font-weight: bold;'>© " . date('Y') . " <a href='{$baseUrl}' style='color: #e31e24; text-decoration: none; font-weight: bold;'>Botica Modern</a> All Rights Reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}

