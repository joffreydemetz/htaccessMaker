<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker;

/**
 * HtPasswd
 *
 * This class is used to manage users for .htpasswd files.
 * It allows you to add users with their passwords,
 * and it provides a method to convert the user data into a string format suitable for .ht
 * passwd files.
 *
 * It uses APR1-MD5 encryption for passwords, which is compatible with Apache's htpasswd utility.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class HtPasswd
{
    /**
     * The cost of a bcrypt hash. Apache checks the password on every request, images
     * included: PHP's own default (12) takes a quarter of a second each time.
     */
    private const int BCRYPT_COST = 8;

    /** @var list<array{name: string, encryptedPassword: string}> */
    protected array $users = [];

    /**
     * Render the .htpasswd file: one "name:hash" line per user.
     */
    public function toString(): string
    {
        $str = '';

        foreach ($this->users as $user) {
            $str .= $user['name'] . ':' . $user['encryptedPassword'] . "\n";
        }

        return $str;
    }

    /**
     * @param bool $bcrypt true: a bcrypt hash ($2y$, read by Apache 2.4); false: APR1-MD5, read by every Apache
     *
     * @throws \InvalidArgumentException when the name is empty or holds a ":", a carriage return or a line feed
     */
    public function addUser(string $name, string $password, bool $bcrypt = false): static
    {
        if ('' === $name || strpbrk($name, ":\r\n") !== false) {
            throw new \InvalidArgumentException('A .htpasswd user name cannot be empty or contain ":", a carriage return or a line feed');
        }

        $this->users[] = [
            'name' => $name,
            'encryptedPassword' => $bcrypt ? password_hash($password, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]) : $this->crypt_apr1_md5($password),
        ];
        return $this;
    }

    /**
     * APR1-MD5 encryption method (windows compatible)
     */
    private function crypt_apr1_md5(string $plainpasswd): string
    {
        // 8 characters drawn from the 64 of the APR1 alphabet, with a CSPRNG
        $alphabet = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $salt = '';
        for ($i = 0; $i < 8; $i++) {
            $salt .= $alphabet[random_int(0, 63)];
        }
        $len = strlen($plainpasswd);
        $text = $plainpasswd . '$apr1$' . $salt;
        $bin = pack("H32", md5($plainpasswd . $salt . $plainpasswd));
        for ($i = $len; $i > 0; $i -= 16) {
            $text .= substr($bin, 0, min(16, $i));
        }
        for ($i = $len; $i > 0; $i >>= 1) {
            $text .= ($i & 1) ? chr(0) : $plainpasswd[0];
        }
        $bin = pack("H32", md5($text));

        for ($i = 0; $i < 1000; $i++) {
            $new = ($i & 1) ? $plainpasswd : $bin;
            if (0 !== $i % 3) {
                $new .= $salt;
            }
            if (0 !== $i % 7) {
                $new .= $plainpasswd;
            }
            $new .= ($i & 1) ? $bin : $plainpasswd;
            $bin = pack("H32", md5($new));
        }

        $tmp = '';
        for ($i = 0; $i < 5; $i++) {
            $k = $i + 6;
            $j = $i + 12;
            if (16 === $j) {
                $j = 5;
            }
            $tmp = $bin[$i] . $bin[$k] . $bin[$j] . $tmp;
        }

        $tmp = chr(0) . chr(0) . $bin[11] . $tmp;
        $tmp = strtr(strrev(substr(base64_encode($tmp), 2)), "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/", "./0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz");
        return "$" . "apr1" . "$" . $salt . "$" . $tmp;
    }
}
