<?php

namespace App\Services;

/** Email-safe HTML and plain text generated from the same message data. */
final class TransactionalEmailTemplate
{
    public static function escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function safeUrl(string $url): string
    {
        $parts = parse_url($url);
        return is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
            && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])
            && !preg_match('/[\x00-\x20\x7f]/', $url) ? $url : '';
    }

    public static function appUrl(string $path): string
    {
        return rtrim(config('App')->baseURL, '/') . '/' . ltrim($path, '/');
    }

    public static function money($value): string
    {
        return 'PHP ' . number_format(is_numeric($value) ? (float) $value : 0, 2);
    }

    public static function date($value): string
    {
        if (!is_string($value) || trim($value) === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($value, new \DateTimeZone('Asia/Manila')))
                ->setTimezone(new \DateTimeZone('Asia/Manila'))->format('M j, Y, g:i A') . ' PHT';
        } catch (\Exception $e) {
            return '';
        }
    }

    public static function variations($value): string
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        $parts = [];
        foreach (is_array($value) ? $value : [] as $variation) {
            if (is_array($variation) && isset($variation['option_name'])) {
                $parts[] = (!empty($variation['variation_name']) ? $variation['variation_name'] . ': ' : '') . $variation['option_name'];
            }
        }
        return implode(' / ', $parts);
    }

    public static function render(array $message): array
    {
        $e = [self::class, 'escape'];
        $title = $e($message['title']);
        $name = $e($message['name'] ?? 'there');
        $intro = $e($message['intro'] ?? '');
        $support = filter_var($message['reply_to'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'cspcpaxs@zohomail.com';
        $text = [
            'PRODAXSYS | CSPC Production and Auxiliary Services',
            $message['title'], '', 'Hello ' . ($message['name'] ?? 'there') . ',', '', $message['intro'] ?? '',
        ];
        $html = '<p style="margin:0 0 14px">Hello ' . $name . ',</p><p style="margin:0 0 24px">' . nl2br($intro) . '</p>';
        if (isset($message['code'])) {
            $label = $message['code_label'] ?? 'Verification code';
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;background:#f2f5fa;border:1px solid #dbe2ed;border-radius:8px"><tr><td align="center" style="padding:20px 12px"><p style="margin:0 0 8px;font-size:13px;color:#526079">' . $e($label) . '</p><div style="font:700 30px/1.4 Courier New,monospace;letter-spacing:4px;color:#071f49">' . $e($message['code']) . '</div></td></tr></table>';
            $text[] = "\n" . $label . ': ' . $message['code'];
        }
        $facts = '';
        foreach ($message['facts'] ?? [] as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $facts .= '<tr><th scope="row" width="40%" style="padding:10px 12px;text-align:left;vertical-align:top;font-size:13px;font-weight:400;color:#526079;border-bottom:1px solid #e8edf3">' . $e($label) . '</th><td style="padding:10px 12px;vertical-align:top;border-bottom:1px solid #e8edf3;word-break:break-word">' . nl2br($e($value)) . '</td></tr>';
            $text[] = $label . ': ' . $value;
        }
        if ($facts !== '') {
            $html .= '<table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:0 0 24px;background:#f9fafc">' . $facts . '</table>';
        }
        if (!empty($message['items'])) {
            $rows = '';
            $text[] = "\nItems:";
            foreach ($message['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $product = $item['product_name'] ?? $item['name'] ?? 'Product';
                $qty = (int) ($item['quantity'] ?? 1);
                $unit = $item['price'] ?? $item['unit_price'] ?? 0;
                $amount = self::money((float) $unit * $qty);
                $variants = self::variations($item['selected_variations'] ?? []);
                $rows .= '<tr><td style="padding:12px 6px;border-bottom:1px solid #e8edf3;word-break:break-word"><strong>' . $e($product) . '</strong>' . ($variants !== '' ? '<br><span style="font-size:12px;color:#526079">' . $e($variants) . '</span>' : '') . '<br><span style="font-size:12px;color:#526079">' . $e(self::money($unit)) . ' each</span></td><td align="center" style="padding:12px 4px;border-bottom:1px solid #e8edf3;vertical-align:top">' . $qty . '</td><td align="right" style="padding:12px 6px;border-bottom:1px solid #e8edf3;vertical-align:top;white-space:nowrap">' . $e($amount) . '</td></tr>';
                $text[] = '- ' . $product . ($variants !== '' ? ' (' . $variants . ')' : '') . ' x ' . $qty . ' @ ' . self::money($unit) . ' = ' . $amount;
            }
            $html .= '<table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:0 0 20px;font-size:13px"><thead><tr><th scope="col" align="left" style="padding:8px 6px;border-bottom:2px solid #dbe2ed">Item</th><th scope="col" width="34" style="padding:8px 4px;border-bottom:2px solid #dbe2ed">Qty</th><th scope="col" align="right" style="padding:8px 6px;border-bottom:2px solid #dbe2ed">Amount</th></tr></thead><tbody>' . $rows . '</tbody></table>';
        }
        if (isset($message['total'])) {
            $totalLabel = $message['total_label'] ?? 'Total amount';
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;background:#edf3fa"><tr><td style="padding:16px 12px;font-weight:700">' . $e($totalLabel) . '</td><td align="right" style="padding:16px 12px;font-weight:700;color:#071f49">' . $e(self::money($message['total'])) . '</td></tr></table>';
            $text[] = $totalLabel . ': ' . self::money($message['total']);
        }
        foreach ($message['sections'] ?? [] as $section) {
            $html .= '<h2 style="margin:24px 0 8px;font-size:16px;color:#071f49">' . $e($section['title']) . '</h2>';
            $text[] = "\n" . $section['title'] . ':';
            foreach ((array) ($section['lines'] ?? []) as $line) {
                $html .= '<p style="margin:0 0 8px">' . nl2br($e($line)) . '</p>';
                $text[] = $line;
            }
        }
        if (!empty($message['qr'])) {
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:24px 0"><tr><td align="center"><img src="' . $e($message['qr']) . '" width="180" height="180" alt="Verification QR code. You can also view this code in your PRODAXSYS account." style="display:block;width:180px;height:180px;max-width:100%"><p style="margin:10px 0 0;font-size:12px;color:#526079">Present this QR code to staff for verification.</p></td></tr></table>';
            $text[] = "\nYour verification QR code is included in the HTML version. You can also view it in your PRODAXSYS account.";
        }
        $url = self::safeUrl($message['action']['url'] ?? '');
        if ($url !== '') {
            $label = $message['action']['label'] ?? 'Open PRODAXSYS';
            $html .= '<table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0 14px"><tr><td bgcolor="#071f49" style="border-radius:6px;text-align:center"><a href="' . $e($url) . '" style="display:inline-block;padding:14px 22px;border:1px solid #071f49;border-radius:6px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">' . $e($label) . '</a></td></tr></table><p style="margin:0 0 24px;font-size:12px;color:#526079;word-break:break-all">Or open this link:<br><a href="' . $e($url) . '" style="color:#164d8c">' . $e($url) . '</a></p>';
            $text[] = "\n" . $label . ': ' . $url;
        }
        if (!empty($message['note'])) {
            $html .= '<p style="margin:24px 0 0;padding-top:18px;border-top:1px solid #e8edf3;font-size:13px;color:#526079">' . nl2br($e($message['note'])) . '</p>';
            $text[] = "\n" . $message['note'];
        }
        $logo = static function (string $brand, string $alt) use ($message, $e): string {
            return !empty($message['logos'][$brand]) ? '<img src="' . $e($message['logos'][$brand]) . '" width="48" height="48" alt="' . $alt . '" style="display:block;width:48px;height:48px;border:0">' : $alt;
        };
        $cspc = $logo('cspc', 'CSPC');
        $paxs = $logo('paxs', 'PAXS');
        $supportHtml = $e($support);
        $html = <<<HTML
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>{$title} | PRODAXSYS</title></head>
<body style="margin:0;padding:0;background:#f1f4f8;color:#25334b;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#f1f4f8"><tr><td align="center" style="padding:24px 12px">
<!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #dbe2ed;border-top:4px solid #e5ad31;border-radius:8px">
<tr><td style="padding:20px 20px 18px;border-bottom:1px solid #e8edf3"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td width="48" valign="middle">{$cspc}</td><td align="center" valign="middle" style="padding:0 8px"><div style="font-size:20px;font-weight:700;letter-spacing:1px;color:#071f49">PRODAXSYS</div><div style="font-size:11px;color:#526079;line-height:1.4">Production and Auxiliary Services</div></td><td width="48" valign="middle">{$paxs}</td></tr></table></td></tr>
<tr><td style="padding:26px 20px"><h1 style="margin:0 0 20px;font-size:24px;line-height:1.3;color:#071f49">{$title}</h1>{$html}</td></tr>
<tr><td style="padding:18px 20px;border-top:1px solid #e8edf3;background:#f9fafc;font-size:12px;color:#526079"><strong>Camarines Sur Polytechnic Colleges</strong><br>Production and Auxiliary Services · Nabua, Camarines Sur<br>Questions? <a href="mailto:{$supportHtml}" style="color:#164d8c">{$supportHtml}</a><br>This is an automated PRODAXSYS account or transaction notification.</td></tr>
</table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>
HTML;
        $text[] = "\nCamarines Sur Polytechnic Colleges\nProduction and Auxiliary Services | Nabua, Camarines Sur\nQuestions? " . $support . "\nThis is an automated PRODAXSYS account or transaction notification.";
        return ['html' => $html, 'text' => implode("\n", $text)];
    }
}
