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
use JDZ\HtaccessMaker\Directive\AddType;

/**
 * MimeTypes Container
 *
 * This container is responsible for handling MIME type definitions
 * in the .htaccess file. It allows you to add custom MIME types,
 * set common web types, image types, and document types.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MimeTypes extends Container
{
    protected array $defaults = [
        'mimeTypes' => [],
        'includeCommonWeb' => false,
        'includeImages' => false,
        'includeDocuments' => false,
    ];

    /**
     * Merge the config like Container::parseConfig(); when it gives no mimeTypes and
     * does not set includeCommonWeb itself, includeCommonWeb is turned on.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>|false
     */
    protected function parseConfig(array $config): array|false
    {
        // the common web types are the default only when the config does not say includeCommonWeb itself
        $commonWebGiven = array_key_exists('includeCommonWeb', $config);

        $config = parent::parseConfig($config);

        if ($config && empty($config['mimeTypes']) && !$commonWebGiven) {
            $config['includeCommonWeb'] = true;
        }

        if (false === $config) {
            return false;
        }

        return $config;
    }

    /**
     * Add the AddType lines the config asks for.
     *
     * Config keys:
     * - mimeTypes: custom types, as type => extension(s) or a list of ['type' => ..., 'extensions' => [...]]
     * - includeCommonWeb: add the CSS, JS, JSON, XML, SVG, icon, text and font types
     * - includeImages: add the image types
     * - includeDocuments: add the PDF and Office types
     * - enabled: see Container::parseConfig()
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        // Add custom MIME types
        if ($config['mimeTypes']) {
            $this->addMimeTypes($config['mimeTypes']);
        }

        // Add common web types if requested
        if ($config['includeCommonWeb']) {
            $this->addCommonWebTypes();
        }

        // Add image types if requested
        if ($config['includeImages']) {
            $this->addImageTypes();
        }

        // Add document types if requested
        if ($config['includeDocuments']) {
            $this->addDocumentTypes();
        }
    }

    /**
     * Add a single MIME type with its file extensions
     *
     * Renders "AddType type .ext1 .ext2"; nothing when the type or the extensions are empty.
     *
     * @param string[] $extensions File extensions, with their leading dot.
     */
    public function addMimeType(string $mimeType, array $extensions): static
    {
        if ($mimeType && $extensions) {
            $this->addDirective(new AddType($mimeType . ' ' . implode(' ', $extensions)));
        }
        return $this;
    }

    /**
     * Add multiple MIME types
     *
     * @param array<mixed> $mimeTypes Either type => extension(s) (a string or a list),
     * or a list of ['type' => string, 'extensions' => string[]].
     */
    public function addMimeTypes(array $mimeTypes): static
    {
        foreach ($mimeTypes as $key => $value) {
            // Handle both formats:
            // Simple: ['application/json' => '.json', 'text/css' => '.css']
            // Structured: [['type' => 'application/json', 'extensions' => ['.json']]]
            if (is_string($key)) {
                // Simple format: key is mime type, value is extension(s)
                $extensions = is_array($value) ? $value : [$value];
                $this->addMimeType($key, $extensions);
            } else {
                // Structured format: value is array with 'type' and 'extensions'
                $this->addMimeType($value['type'], $value['extensions']);
            }
        }
        return $this;
    }

    /**
     * Add common web MIME types
     */
    public function addCommonWebTypes(): static
    {
        $commonTypes = [
            ['type' => 'text/css', 'extensions' => ['.css']],
            ['type' => 'text/javascript', 'extensions' => ['.js']],
            ['type' => 'application/json', 'extensions' => ['.json']],
            ['type' => 'application/xml', 'extensions' => ['.xml']],
            ['type' => 'image/svg+xml', 'extensions' => ['.svg', '.svgz']],
            ['type' => 'image/x-icon', 'extensions' => ['.ico']],
            ['type' => 'text/plain', 'extensions' => ['.txt']],
            ['type' => 'font/woff', 'extensions' => ['.woff']],
            ['type' => 'font/woff2', 'extensions' => ['.woff2']],
            ['type' => 'font/ttf', 'extensions' => ['.ttf']],
            ['type' => 'font/otf', 'extensions' => ['.otf']],
            ['type' => 'font/eot', 'extensions' => ['.eot']],
        ];

        return $this->addMimeTypes($commonTypes);
    }

    /**
     * Add common image MIME types
     */
    public function addImageTypes(): static
    {
        $imageTypes = [
            ['type' => 'image/jpeg', 'extensions' => ['.jpg', '.jpeg']],
            ['type' => 'image/png', 'extensions' => ['.png']],
            ['type' => 'image/gif', 'extensions' => ['.gif']],
            ['type' => 'image/webp', 'extensions' => ['.webp']],
            ['type' => 'image/avif', 'extensions' => ['.avif']],
            ['type' => 'image/bmp', 'extensions' => ['.bmp']],
            ['type' => 'image/tiff', 'extensions' => ['.tiff', '.tif']],
            ['type' => 'image/x-icon', 'extensions' => ['.ico']],
        ];

        return $this->addMimeTypes($imageTypes);
    }

    /**
     * Add common document MIME types
     */
    public function addDocumentTypes(): static
    {
        $documentTypes = [
            ['type' => 'application/pdf', 'extensions' => ['.pdf']],
            ['type' => 'application/msword', 'extensions' => ['.doc']],
            ['type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'extensions' => ['.docx']],
            ['type' => 'application/vnd.ms-excel', 'extensions' => ['.xls']],
            ['type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'extensions' => ['.xlsx']],
            ['type' => 'application/vnd.ms-powerpoint', 'extensions' => ['.ppt']],
            ['type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'extensions' => ['.pptx']],
        ];

        return $this->addMimeTypes($documentTypes);
    }
}
