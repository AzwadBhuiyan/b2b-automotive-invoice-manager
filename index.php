<?php
declare(strict_types=1);

require __DIR__ . '/invoice.php';
$config = require __DIR__ . '/config.php';
$company = $config['company'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/vendor/autoload.php';

    // One place that reads the form, so that nothing reaches the PDF without being escaped.
    // mPDF acts on the HTML it is given: an unescaped <img> tag in a text field would make
    // this server fetch whatever address it points to.
    $field = fn (string $name): string => e($_POST[$name] ?? '');
    $date = function (string $name): string {
        $value = is_string($_POST[$name] ?? null) ? date_create($_POST[$name]) : false;
        return $value ? $value->format('d M Y') : '-';
    };

    $invoice = calculate_invoice($_POST);

    $rows = '';
    foreach ($invoice['lines'] as $line) {
        $rows .= '<tr>'
            . '<td>' . e($line['description']) . '</td>'
            . '<td>' . e($line['mode']) . '</td>'
            . '<td>' . e($line['basis']) . '</td>'
            . '<td class="number">' . ($line['rate'] > 0 ? money($line['rate']) : '-') . '</td>'
            . '<td class="number">' . ($line['usd'] > 0 ? money($line['usd']) : '-') . '</td>'
            . '<td class="number">' . money($line['jpy']) . '</td>'
            . '<td class="number">' . ($line['vat'] > 0 ? money($line['vat']) : '-') . '</td>'
            . '<td class="number">' . money($line['quantity']) . '</td>'
            . '<td class="number">' . money($line['amount']) . '</td>'
            . '</tr>';
    }

    $bank = '';
    foreach ($config['bank'] as $label => $value) {
        $bank .= '<tr><td><b>' . e($label) . '</b></td><td>' . e($value) . '</td></tr>';
    }

    $logo = $company['logo'] ? '<img src="' . e($company['logo']) . '" width="110">' : '';
    $address = '<b>' . e($company['name']) . '</b><br>' . e($company['address'])
        . '<br>Postcode: ' . e($company['postcode']) . '<br>Tel: ' . e($company['phone'])
        . '<br>Email: ' . e($company['email']) . '<br>Registration: ' . e($company['registration']);

    $late = array_filter([
        $_POST['fine_5_days'] ?? '' ? 'first 5 days: JPY ' . money(number($_POST['fine_5_days'])) : '',
        $_POST['fine_10_days'] ?? '' ? 'after 10 days: JPY ' . money(number($_POST['fine_10_days'])) . ' a week until the shipment is released' : '',
    ]);

    $html = '
    <style>
        body { font-family: dejavusans, sans-serif; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        h3 { background-color: navy; color: #ffffff; padding: 4px 8px; font-size: 10pt; margin: 14px 0 6px; }
        .lines th { background-color: navy; color: #ffffff; padding: 4px; border: 1px solid #000000; }
        .lines td { padding: 4px; border: 1px solid #000000; }
        .number { text-align: right; }
        .total td { background-color: navy; color: #ffffff; font-weight: bold; }
    </style>
    <table><tr>
        <td width="40%">' . $address . '</td>
        <td width="25%" align="center">' . $logo . '</td>
        <td width="35%" align="right">
            <b>Invoice no.</b> ' . $field('invoice_no') . '<br>
            <b>Invoice date</b> ' . $date('date') . '<br>
            <b>Payable by</b> ' . $date('due_date') . '
        </td>
    </tr></table>

    <h3>Invoice to</h3>
    ' . $field('client_name') . '<br>' . $field('client_address') . '<br>
    Tel: ' . $field('client_tel') . '<br>Email: ' . $field('client_email') . '

    <h3>Order details</h3>
    <table><tr>
        <td width="50%">Booking: ' . $field('booking') . '<br>Carrier: ' . $field('carrier') . '<br>
            POL-POD: ' . $field('pol_pod') . '<br>Vessel, voyage: ' . $field('vessel_voyage') . '<br>
            ETD-ETA: ' . $field('etd_eta') . '</td>
        <td width="50%">Package: ' . $field('package') . '<br>Commodity: ' . $field('commodity') . '<br>
            Cargo mode: ' . $field('cargo_mode') . '<br>Size: ' . $field('size') . '</td>
    </tr></table>
    <br>
    <table class="lines">
        <tr><th width="31%">Description</th><th width="8%">Mode</th><th width="8%">Basis</th><th width="9%">Rate</th>
            <th width="9%">USD</th><th width="10%">JPY</th><th width="7%">VAT %</th><th width="6%">Qty</th><th width="12%">Total JPY</th></tr>
        ' . $rows . '
        <tr><td colspan="8" align="right">Total before tax</td><td class="number">' . money($invoice['net']) . '</td></tr>
        <tr><td colspan="8" align="right">Taxable amount</td><td class="number">' . money($invoice['taxable']) . '</td></tr>
        <tr><td colspan="8" align="right">VAT</td><td class="number">' . money($invoice['vat']) . '</td></tr>
        <tr class="total"><td colspan="8" align="right">Total to pay (JPY)</td><td class="number">' . money($invoice['total']) . '</td></tr>
    </table>

    <h3>Bank details</h3>
    <table style="width: 60%">' . $bank . '</table>
    <br><b>Note:</b> Please pay the total within ' . (int) $config['payment_days'] . ' days of ETD.'
        . ($late ? ' Late payment charges: ' . implode('; ', $late) . '.' : '');

    $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir() . '/mpdf', 'mode' => 'utf-8']);
    $mpdf->autoScriptToLang = true; // picks a font that has Japanese or Bangla characters when needed
    $mpdf->autoLangToFont = true;
    $mpdf->WriteHTML($html);
    $mpdf->Output('invoice.pdf', 'D');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($company['name']) ?>: new invoice</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <main>
        <h1><?= e($company['name']) ?></h1>

        <form method="post">
            <fieldset class="grid">
                <legend>Invoice</legend>
                <label>Invoice no. <input name="invoice_no" required></label>
                <label>Date <input type="date" name="date" required></label>
                <label>Due date <input type="date" name="due_date" required></label>
            </fieldset>

            <fieldset class="grid">
                <legend>Invoice to</legend>
                <label>Client name <input name="client_name" required></label>
                <label>Address <input name="client_address" required></label>
                <label>Email <input type="email" name="client_email" required></label>
                <label>Phone <input name="client_tel" required></label>
            </fieldset>

            <fieldset class="grid">
                <legend>Order details</legend>
                <label>Booking <input name="booking"></label>
                <label>Carrier <input name="carrier"></label>
                <label>POL-POD <input name="pol_pod"></label>
                <label>Vessel, voyage <input name="vessel_voyage"></label>
                <label>ETD-ETA <input name="etd_eta"></label>
                <label>Package <input name="package"></label>
                <label>Commodity <input name="commodity"></label>
                <label>Cargo mode <input name="cargo_mode"></label>
                <label>Size <input name="size"></label>
            </fieldset>

            <fieldset>
                <legend>Products</legend>
                <p>Enter a price in yen, or a price in US dollars with an exchange rate.</p>
                <div class="scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Description</th><th>Mode</th><th>Basis</th><th>Exchange rate</th>
                                <th>USD</th><th>JPY</th><th>VAT %</th><th>Quantity</th><th></th>
                            </tr>
                        </thead>
                        <tbody id="products">
                            <tr>
                                <td><input name="product_name[]" aria-label="Description" required></td>
                                <td><input name="mode[]" aria-label="Mode"></td>
                                <td><input name="basis[]" aria-label="Basis"></td>
                                <td><input type="number" min="0" step="any" name="exchange_rate[]" aria-label="Exchange rate"></td>
                                <td><input type="number" min="0" step="any" name="price_usd[]" aria-label="Price in US dollars"></td>
                                <td><input type="number" min="0" step="any" name="price_jpy[]" aria-label="Price in yen"></td>
                                <td><input type="number" min="0" step="any" name="vat[]" aria-label="VAT percent"></td>
                                <td><input type="number" min="0" step="any" name="quantity[]" aria-label="Quantity" required></td>
                                <td><button type="button" class="remove" aria-label="Remove this product">&times;</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" id="add">Add product</button>
            </fieldset>

            <fieldset class="grid">
                <legend>Late payment (optional)</legend>
                <label>First 5 days, JPY <input type="number" min="0" name="fine_5_days"></label>
                <label>After 10 days, JPY a week <input type="number" min="0" name="fine_10_days"></label>
            </fieldset>

            <p id="problem" role="alert"></p>
            <button type="submit">Create PDF</button>
        </form>
    </main>
    <script src="form.js"></script>
</body>

</html>
