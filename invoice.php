<?php
// The two parts of an invoice that must be right: the sums, and safe output.

/** Make a value safe to place inside HTML. Used for everything that comes from the form. */
function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** A form value as a number. Anything that is not a positive number becomes 0. */
function number(mixed $value): float
{
    return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
}

/** Show an amount with thousands separators, and decimals only when there are any. */
function money(float $amount): string
{
    $amount = round($amount, 2);
    return number_format($amount, floor($amount) === $amount ? 0 : 2);
}

/**
 * Work out every line and the totals, in yen.
 *
 * A line can be priced in yen, or in US dollars with an exchange rate. Dollars win if both are given.
 * Tax is added per line, because one invoice can mix taxed and untaxed items.
 *
 * @param array $form the submitted form
 * @return array{lines: array, taxable: float, vat: float, net: float, total: float}
 */
function calculate_invoice(array $form): array
{
    $lines = [];
    $taxable = $vat = $net = 0.0;
    $column = fn (string $name, int $i) => is_array($form[$name] ?? null) ? ($form[$name][$i] ?? '') : '';
    $count = is_array($form['product_name'] ?? null) ? count($form['product_name']) : 0;

    for ($i = 0; $i < $count; $i++) {
        $rate = number($column('exchange_rate', $i));
        $usd = number($column('price_usd', $i));
        $price = $usd > 0 && $rate > 0 ? $usd * $rate : number($column('price_jpy', $i));
        $quantity = number($column('quantity', $i));
        $percent = number($column('vat', $i));
        $amount = $price * $quantity;

        $net += $amount;
        $vat += $amount * $percent / 100;
        $taxable += $percent > 0 ? $amount : 0;

        $lines[] = [
            'description' => $column('product_name', $i),
            'mode' => $column('mode', $i),
            'basis' => $column('basis', $i),
            'rate' => $rate,
            'usd' => $usd,
            'jpy' => $price,
            'vat' => $percent,
            'quantity' => $quantity,
            'amount' => $amount,
        ];
    }

    return ['lines' => $lines, 'taxable' => $taxable, 'vat' => $vat, 'net' => $net, 'total' => $net + $vat];
}
