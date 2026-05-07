<?php

class UserMailHelper {
    public static function getUserTemplate($order, $items) {
        $baseUrl = "https://boticamodern.com/";
        $itemsHtml = '';
        foreach ($items as $item) {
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
                        <h1 style='color: #e31e24; margin: 0; font-size: 42px; line-height: 1; font-weight: bold;'>Botica Modern</h1>
                        <p style='margin: 0; font-size: 18px; font-weight: bold; color: #333; text-transform: uppercase; letter-spacing: 1px;'>Online Pharmacy</p>
                    </a>
                </div>

                <!-- Red Banner -->
                <div style='background-color: #e31e24; color: #ffffff; padding: 12px; text-align: center; font-weight: bold; font-size: 19px;'>
                    Please call for order confirmation and tracking details: <a href='tel:+18886515073' style='color: #fff; text-decoration: none;'>+1-888-651-5073</a>
                </div>

                <div style='padding: 25px 25px 5px 25px;'>
                    <!-- Customer Welcome Text -->
                    <div style='background: #f9f9f9; padding: 15px; border-left: 5px solid #e31e24; margin-bottom: 20px;'>
                        <p style='margin: 0; font-size: 17px; color: #111; font-weight: bold;'>Hello {$order['first_name']},</p>
                        <p style='margin: 5px 0 0 0; font-size: 15px; color: #444;'>Your order has been received and is currently being processed. Our team will contact you shortly for confirmation.</p>
                    </div>

                    <p style='font-size: 16px; color: #444;'>Order summary for <strong>{$order['first_name']} {$order['last_name']}</strong>:</p>
                    <p style='font-weight: bold; font-size: 18px; color: #111;'>Paid with Credit Card ending in {$order['card_last4']}</p>
                    
                    <h3 style='margin-bottom: 5px; font-size: 20px; color: #111;'>Order details</h3>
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
                    </table>

                    <table style='width: 100%; margin-top: 30px; border-collapse: collapse;'>
                        <tr>
                            <td style='width: 48%; vertical-align: top;'>
                                <h4 style='color: #e31e24; margin-top: 0; margin-bottom: 10px; font-size: 18px;'>Billing address</h4>
                                <div style='border: 3px solid #ccc; padding: 15px; min-height: 150px;'>
                                    <p style='font-size: 15px; margin: 0; line-height: 1.6; color: #444;'>
                                        <strong>{$order['first_name']} {$order['last_name']}</strong><br>
                                        {$order['address']}<br>
                                        {$order['city']}, {$order['state']} {$order['zip']}<br>
                                        <strong>Phone:</strong> <a href='tel:{$order['phone']}' style='color: #333; text-decoration: none;'>{$order['phone']}</a>
                                    </p>
                                </div>
                            </td>
                            <td style='width: 4%;'></td>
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

                    <p style='text-align: center; font-size: 16px; margin-top: 20px; margin-bottom: 0; color: #666;'>Thanks for shopping with us!</p>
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
