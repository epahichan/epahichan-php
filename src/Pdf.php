<?php

namespace Epahichan;

/** Check a signed PDF on your own server. No network: the shared ePahichan core does the work. */
final class Pdf
{
    private static ?\FFI $core = null;

    /**
     * @param string[] $roots roots (DER); if given, a chain must end in one of them
     * @param array{certificate_sha256?: string, national_id?: string, name?: string, document?: string} $expect document is the PDF you sent to be signed
     */
    public static function verify(string $pdf, array $roots = [], bool $allowTest = false, ?string $password = null, array $expect = []): Report
    {
        $options = ['roots' => array_map('base64_encode', array_values($roots)), 'allow_test' => $allowTest];
        if ($password !== null) {
            $options['password'] = $password;
        }
        if (isset($expect['document'])) {
            $expect['document'] = base64_encode($expect['document']);
        }
        if ($expect !== []) {
            $options['expect'] = $expect;
        }
        $core = self::$core ??= self::load();
        $answer = $core->ep_verify($pdf, strlen($pdf), json_encode($options, JSON_THROW_ON_ERROR));
        try {
            $report = json_decode(\FFI::string($answer), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            $core->ep_string_free($answer);
        }
        if (isset($report['code'])) {
            throw new EpahichanException($report['code'], 'The PDF could not be checked: ' . $report['code']);
        }
        return new Report($report['ok'], $report['reason'] ?? null, $report['signatures'] ?? []);
    }

    private static function load(): \FFI
    {
        $path = getenv('EPAHICHAN_VERIFY_LIB');
        if (!$path) {
            $cpu = in_array(strtolower(php_uname('m')), ['arm64', 'aarch64'], true) ? 'arm64' : 'x64';
            [$system, $name] = match (PHP_OS_FAMILY) {
                'Darwin' => ['osx', 'libepahichan_sign_c.dylib'],
                'Windows' => ['win', 'epahichan_sign_c.dll'],
                default => ['linux', 'libepahichan_sign_c.so'],
            };
            $path = dirname(__DIR__) . "/native/$system-$cpu/$name";
        }
        return \FFI::cdef(
            'char *ep_verify(const char *pdf, size_t len, const char *options_json); void ep_string_free(char *value);',
            $path,
        );
    }
}
