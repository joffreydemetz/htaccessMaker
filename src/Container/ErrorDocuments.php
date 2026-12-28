<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker\Container;

use JDZ\HtaccessMaker\Container;
use JDZ\HtaccessMaker\Directive\ErrorDocument;

/**
 * Container for managing custom error documents
 *
 * Handles the configuration of custom error pages for different HTTP status codes.
 * Allows defining custom error pages that are shown when specific HTTP errors occur.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ErrorDocuments extends Container
{
    protected array $defaults = [
        'errorDocuments' => [
            ['code' => 404, 'url' => '/error-404.html'],
        ],
        'commonErrorPages' => null,
        'customErrors' => [],
    ];

    /**
     * Process configuration array to generate error document directives
     *
     * Expected configuration format:
     * [
     *   'errorDocuments' => [
     *     ['code' => 404, 'url' => '/errors/404.html'],
     *     ['code' => 500, 'url' => '/errors/500.html']
     *   ],
     *   'commonErrorPages' => '/errors',  // Optional: adds common error pages
     *   'customErrors' => [               // Optional: individual error mappings
     *     404 => '/custom-404.html',
     *     500 => '/custom-500.html'
     *   ]
     * ]
     *
     * errorDocuments also accepts the code => url form, and defaults to a 404 => /error-404.html entry.
     * The "enabled" key works as described in Container::parseConfig().
     *
     * @param array<string, mixed> $config Configuration array
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        // Add error documents from array - handle both formats
        if ($config['errorDocuments']) {
            // Simple approach: if all keys are strings or integers and all values are strings, treat as simple format
            $isSimpleFormat = true;
            foreach ($config['errorDocuments'] as $key => $value) {
                if ((!is_string($key) && !is_int($key)) || !is_string($value)) {
                    $isSimpleFormat = false;
                    break;
                }
            }

            if ($isSimpleFormat) {
                // Simple format: ['404' => '/404.html', '500' => '/500.html'] or [404 => '/404.html', 500 => '/500.html']
                foreach ($config['errorDocuments'] as $code => $url) {
                    $this->addErrorDocument($code, $url);
                }
            } else {
                // Structured format: [['code' => 404, 'url' => '/404.html']]
                $this->addErrorDocuments($config['errorDocuments']);
            }
        }

        // Add common error pages if base URL provided
        if ($config['commonErrorPages']) {
            $this->addCommonErrorPages($config['commonErrorPages']);
        }

        // Add individual custom error mappings
        if ($config['customErrors']) {
            foreach ($config['customErrors'] as $code => $url) {
                $this->addErrorDocument($code, $url);
            }
        }
    }

    /**
     * Add a single error document mapping
     *
     * @param int|string $code The HTTP status code; a string of digits is read as a number.
     *
     * @throws \InvalidArgumentException when the code is not a number
     */
    public function addErrorDocument(int|string $code, string $url): static
    {
        if (is_string($code) && !ctype_digit($code)) {
            throw new \InvalidArgumentException('Not an HTTP status code: ' . $code);
        }

        $this->addDirective(new ErrorDocument((int) $code, $url));
        return $this;
    }

    /**
     * Add multiple error document mappings
     *
     * @param array<array{code: int|string, url: string}> $errorDocuments
     */
    public function addErrorDocuments(array $errorDocuments): static
    {
        foreach ($errorDocuments as $errorDocument) {
            $this->addErrorDocument($errorDocument['code'], $errorDocument['url']);
        }
        return $this;
    }

    /**
     * Add common error document mappings
     */
    public function addCommonErrorPages(string $baseUrl = '/errors'): static
    {
        $commonErrors = [
            400 => 'bad-request.html',
            401 => 'unauthorized.html',
            403 => 'forbidden.html',
            404 => 'not-found.html',
            500 => 'internal-error.html',
            502 => 'bad-gateway.html',
            503 => 'service-unavailable.html',
        ];

        foreach ($commonErrors as $code => $filename) {
            $this->addErrorDocument($code, rtrim($baseUrl, '/') . '/' . $filename);
        }

        return $this;
    }
}
