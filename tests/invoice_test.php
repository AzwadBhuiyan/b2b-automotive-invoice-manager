<?php
// Run with:  php tests/invoice_test.php
declare(strict_types=1);

require __DIR__ . '/../invoice.php';

$failed = 0;
function check(string $what, mixed $got, mixed $want): void
{
    global $failed;
    $ok = $got === $want;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : ': got ' . var_export($got, true)) . "\n";
}

$form = [
    'product_name' => ['Brake pads', 'Freight', 'Priced in dollars without a rate'],
    'exchange_rate' => ['150', '', ''],
    'price_usd' => ['10', '', '99'],
    'price_jpy' => ['1', '20000', '500'],
    'vat' => ['10', '', '0'],
    'quantity' => ['2', '1', '3'],
];
$invoice = calculate_invoice($form);
check('dollars are converted and win over a yen price', $invoice['lines'][0]['amount'], 3000.0);
check('yen price is used when there are no dollars', $invoice['lines'][1]['amount'], 20000.0);
check('dollars without a rate fall back to the yen price', $invoice['lines'][2]['amount'], 1500.0);
check('total before tax', $invoice['net'], 24500.0);
check('only taxed lines are taxable', $invoice['taxable'], 3000.0);
check('VAT', $invoice['vat'], 300.0);
check('total to pay includes VAT', $invoice['total'], 24800.0);

check('an empty form gives an empty invoice', calculate_invoice([])['total'], 0.0);
check('text where a list should be does not crash', calculate_invoice(['product_name' => 'x'])['lines'], []);
$bad = calculate_invoice(['product_name' => ['x'], 'price_jpy' => ['abc'], 'quantity' => ['-5']]);
check('letters and negative numbers count as zero', $bad['total'], 0.0);

check('HTML is escaped', e('<img src="http://127.0.0.1/">'), '&lt;img src=&quot;http://127.0.0.1/&quot;&gt;');
check('a list instead of text becomes empty', e(['x']), '');
check('whole amounts have no decimals', money(24800.0), '24,800');
check('other amounts have two', money(1234.5), '1,234.50');

echo $failed ? "\n$failed failed\n" : "\nall passed\n";
exit($failed ? 1 : 0);
