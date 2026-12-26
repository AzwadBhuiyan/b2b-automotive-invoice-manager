# Invoice manager for a car parts trader

[![Tests](https://github.com/AzwadBhuiyan/b2b-automotive-invoice-manager/actions/workflows/tests.yml/badge.svg)](https://github.com/AzwadBhuiyan/b2b-automotive-invoice-manager/actions/workflows/tests.yml)

A small PHP web app that turns a form into a finished PDF invoice. I built it for Desai International Ltd., an automotive parts importer based in Bangladesh, so that prices and tax no longer had to be worked out by hand. It is shared here with their permission, for similar businesses to use.

## What it does

- **Works out the money.** Each product can be priced in yen, or in US dollars with an exchange rate. Tax is set per product, because one invoice can mix taxed and untaxed items.
- **Makes the PDF.** Client, shipment, products, totals, bank details and late payment charges on one page. Text can be in English, Japanese or Bangla.
- **Runs locally.** No account, no database, nothing stored. The form goes straight into the PDF.

## Run it

You need PHP 8.1, 8.2 or 8.3 (the versions the bundled mPDF supports) with the `gd` and `mbstring` extensions. Everything else is included.

```bash
git clone https://github.com/AzwadBhuiyan/b2b-automotive-invoice-manager.git
cd b2b-automotive-invoice-manager
php -S 127.0.0.1:8000
```

Open <http://127.0.0.1:8000>. It also works from the `htdocs` folder of XAMPP.

Put your own company name, address and bank details in [`config.php`](config.php). The ones in this repo are made up. It is meant for one office computer: it has no login, so do not put it on the public internet.

## How it is built

| File | Job |
|---|---|
| `index.php` | The form, and the layout of the PDF |
| `invoice.php` | The sums and the function that makes form input safe to print |
| `config.php` | Company and bank details |
| `form.js`, `style.css` | Adding and removing product lines, and the look of the form |
| `tests/invoice_test.php` | 14 checks of the sums and the escaping. Run with `php tests/invoice_test.php` |
| `vendor/` | [mPDF](https://mpdf.github.io/), which creates the PDF |

## Security review, December 2026

I wrote the first version in 2024. Going back to it with a security eye, I found and fixed:

1. **Form input went into the PDF unescaped.** mPDF acts on the HTML it is given. Typing `<img src="http://127.0.0.1:9999/">` as a product name made the server request that address (server-side request forgery). I confirmed it with a small listener, fixed it by escaping every value in one place, and confirmed that the request no longer happens.
2. **The client's details were written into the code**, bank details included. They now live in a separate file, with made-up values in this repo.
3. **The total left out the tax.** The amount to pay is now the total including VAT.
4. **The sums trusted the form.** Letters and negative numbers now count as zero, and the page no longer raises a PHP warning when nothing is taxed.

## License

This project is open source, and other businesses and developers are free to use and change it. The libraries in `vendor/` keep their own licences. mPDF is under the GPL 2.0.
