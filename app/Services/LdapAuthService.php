<?php

namespace App\Services;

use App\Exceptions\LdapAuthenticationException;

class LdapAuthService
{
    /**
     * Login ke LDAP dengan email (UPN) + password user.
     * Jika bind langsung gagal dan ada service account, fallback:
     *  - bind pakai service account, cari DN user dari mail,
     *  - lalu re-bind sebagai DN user + password user.
     *
     * @throws LdapAuthenticationException
     * @return array{cn: ?string, mail: string}
     */
    public function attempt(string $email, string $password): array
    {
        if (! function_exists('ldap_connect')) {
            throw new LdapAuthenticationException('Ekstensi PHP LDAP belum aktif di server.');
        }

        $host    = env('LDAP_HOST', '10.16.8.8');
        $port    = (int) env('LDAP_PORT', 389);
        $baseDn  = env('LDAP_BASE_DN', 'DC=sdn,DC=id');
        $timeout = (int) env('LDAP_TIMEOUT', 5);

        $conn = @ldap_connect($host, $port);
        if (! $conn) {
            throw new LdapAuthenticationException('Gagal menghubungi server LDAP Active Directory. Pastikan koneksi server internal aktif.');
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, $timeout);

        // 1) Bind langsung pakai UPN (email)
        if (@ldap_bind($conn, $email, $password)) {
            return $this->fetchUserByMail($conn, $baseDn, $email) ?? ['mail' => $email, 'cn' => null];
        }

        // Ambil diagnostic message dari kegagalan bind langsung
        $diagnosticMessage = '';
        @ldap_get_option($conn, LDAP_OPT_DIAGNOSTIC_MESSAGE, $diagnosticMessage);
        $upnAdCode = $this->getAdErrorCode($diagnosticMessage);

        // 2) Fallback: bind service account (jika diset di .env)
        $bindDn   = env('LDAP_BIND_DN');
        $bindPass = env('LDAP_BIND_PASSWORD');

        if ($bindDn && $bindPass) {
            if (@ldap_bind($conn, $bindDn, $bindPass)) {
                $dn = $this->findDnByMail($conn, $baseDn, $email);
                if (! $dn) {
                    throw new LdapAuthenticationException(
                        "Akun email Anda ({$email}) belum terdaftar atau belum tersinkronisasi dengan Active Directory (AD) perusahaan. Silakan hubungi IT Administrator.",
                        '525'
                    );
                }

                if (! @ldap_bind($conn, $dn, $password)) {
                    $fallbackDiagnostic = '';
                    @ldap_get_option($conn, LDAP_OPT_DIAGNOSTIC_MESSAGE, $fallbackDiagnostic);
                    $fallbackAdCode = $this->getAdErrorCode($fallbackDiagnostic);
                    $this->handleAdError($fallbackAdCode);
                }

                return $this->fetchUserByMail($conn, $baseDn, $email) ?? ['mail' => $email, 'cn' => null];
            }
        }

        // Jika tidak ada service account atau service account gagal, gunakan diagnostic dari direct bind
        $this->handleAdError($upnAdCode);
    }

    private function findDnByMail($conn, string $baseDn, string $email): ?string
    {
        $filter = '(mail=' . $this->escapeFilter($email) . ')';
        $sr = @ldap_search($conn, $baseDn, $filter, ['dn']);
        if (! $sr) {
            return null;
        }
        $entries = @ldap_get_entries($conn, $sr);
        if ($entries === false || ($entries['count'] ?? 0) < 1) {
            return null;
        }

        return $entries[0]['dn'] ?? null;
    }

    private function fetchUserByMail($conn, string $baseDn, string $email): ?array
    {
        $filter = '(mail=' . $this->escapeFilter($email) . ')';
        $sr = @ldap_search($conn, $baseDn, $filter, ['cn', 'mail']);
        if (! $sr) {
            return null;
        }
        $entries = @ldap_get_entries($conn, $sr);
        if ($entries === false || ($entries['count'] ?? 0) < 1) {
            return null;
        }

        return [
            'cn'   => $entries[0]['cn'][0] ?? null,
            'mail' => $entries[0]['mail'][0] ?? $email,
        ];
    }

    private function escapeFilter(string $value): string
    {
        return addcslashes($value, "\\*()\x00");
    }

    private function getAdErrorCode(string $diagnosticMessage): ?string
    {
        if (preg_match('/data\s+([0-9a-fA-F]+)/', $diagnosticMessage, $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }

    private function handleAdError(?string $adCode): never
    {
        if ($adCode === '52e') {
            throw new LdapAuthenticationException('Login gagal.', '52e');
        }
        if ($adCode === '532' || $adCode === '773') {
            throw new LdapAuthenticationException('Password Anda telah kedaluwarsa (kebijakan 3 bulanan perusahaan). Silahkan reset password dengan cara menekan tombol ctrl + alt + del.', $adCode);
        }
        if ($adCode === '525') {
            throw new LdapAuthenticationException('Akun email Anda belum terdaftar atau belum tersinkronisasi dengan Active Directory (AD). Silakan hubungi IT Administrator.', '525');
        }
        if ($adCode === '533') {
            throw new LdapAuthenticationException('Akun Active Directory Anda saat ini dinonaktifkan (Disabled). Silakan hubungi IT Administrator.', '533');
        }
        if ($adCode === '775') {
            throw new LdapAuthenticationException('Akun Active Directory Anda saat ini terkunci (Locked Out) karena terlalu banyak percobaan masuk yang salah. Silakan hubungi IT Administrator.', '775');
        }

        throw new LdapAuthenticationException('Kredensial login salah atau akun Active Directory Anda bermasalah.', $adCode);
    }
}
