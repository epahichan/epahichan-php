# epahichan/epahichan

Ask a person to sign a PDF with the certificate on their phone, from your server. Their key never leaves the
phone. PHP 8.1 and later with curl. Checking a signed PDF also needs the `ffi` extension.

```sh
composer require epahichan/epahichan
```

```php
$client = new \Epahichan\Client('sk_test_...');
$request = $client->signingRequests->create(
    signer: ['name' => 'Sita Sharma', 'email' => 'sita@example.com'],
    document: file_get_contents('agreement.pdf'),
    name: 'Loan agreement',
);
```

The person needs an ePahichan account with that email or phone number. The first time, their app asks them to
allow your organization. Test keys work with your own members and with the sample certificate.

## When they have signed

Add a webhook endpoint in the developer portal, then:

```php
$event = \Epahichan\Webhooks::verify(file_get_contents('php://input'), $_SERVER['HTTP_EPAHICHAN_SIGNATURE'] ?? null, 'whsec_...');
if ($event['type'] === 'signing_request.completed') {
    $done = $client->signingRequests->get($event['data']['object']['id']);
    $pdf = $client->signingRequests->download($done['id'], $done['documents'][0]['id']);
}
```

## Check a signed PDF

```php
$result = \Epahichan\Pdf::verify($pdf);
if (!$result->ok) reject($result->reason);
```

Checking a PDF in a web request needs `ffi.enable=true` in `php.ini`. PHP's default only allows it from the command line.

`ok` is false for a test, untrusted, revoked, edited or wrong-signer file, and `reason` says which. It runs on
your server with no network call.

## Other calls

`files->upload($pdf)`, `signingRequests->get($id)`, `->cancel($id)`, `->list(['limit' => 20])`. Errors are
`EpahichanException` with a stable `errorCode`, such as `signer_not_found`.
