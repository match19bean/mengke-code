<?php

namespace CptwAndYunwu\EpubReader\Services {
    if (! function_exists(__NAMESPACE__ . '\\openssl_encrypt')) {
        /**
         * @param  string|null  $tag
         */
        function openssl_encrypt(
            string $data,
            string $cipherAlgo,
            string $passphrase,
            int $options = 0,
            string $iv = '',
            ?string &$tag = null,
            string $aad = '',
            int $tagLength = 16
        ): string|false {
            if (! empty($GLOBALS['__tests_force_epub_encrypt_failure'])) {
                return false;
            }

            return \openssl_encrypt($data, $cipherAlgo, $passphrase, $options, $iv, $tag, $aad, $tagLength);
        }
    }
}

namespace {

    use CptwAndYunwu\EpubReader\Services\EpubEncryptor;

    beforeEach(function (): void {
        $GLOBALS['__tests_force_epub_encrypt_failure'] = false;
    });

    afterEach(function (): void {
        $GLOBALS['__tests_force_epub_encrypt_failure'] = false;
    });

    it('成功加密會產出可解密的密文', function () {
        $key = random_bytes(32);
        $plaintext = 'EPUB 測試內容';

        $result = EpubEncryptor::encrypt($plaintext, $key);

        expect($result)
            ->toHaveKeys(['cipher', 'iv', 'tag'])
            ->and(strlen($result['iv']))->toBe(12)
            ->and(strlen($result['cipher']))->toBeGreaterThan(0)
            ->and(strlen($result['tag']))->toBeGreaterThan(0);

        $decrypted = openssl_decrypt(
            $result['cipher'],
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $result['iv'],
            $result['tag']
        );

        expect($decrypted)->toBe($plaintext);
    });

    it('當 openssl_encrypt 失敗時會丟出例外', function () {
        $GLOBALS['__tests_force_epub_encrypt_failure'] = true;

        expect(fn () => EpubEncryptor::encrypt('content', random_bytes(32)))
            ->toThrow(RuntimeException::class, 'EPUB encrypt failed');
    });

}
