<?php

declare(strict_types=1);

namespace Terminal42\NotificationCenterBundle\Test\Twig;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class FileTokenTemplateTest extends TestCase
{
    public function testDownloadUrlsKeepTheirSignatureInBothFormats(): void
    {
        $signer = new UriSigner('test-secret');
        $signedUrl = $signer->sign('https://example.com/notifications/download/voucher?foo=one&bar=two');

        $twig = new Environment(new FilesystemLoader(__DIR__.'/../../contao/templates/notification_center'));
        $twig->addFunction(new TwigFunction('notification_center_file_url', static fn (): string => $signedUrl));
        $twig->addFilter(new TwigFilter('format_bytes', static fn (int $bytes): string => $bytes.' B'));

        $template = $twig->load('file_token.html.twig');
        $files = ['voucher' => ['name' => 'upload.pdf', 'size' => 123]];

        $html = $template->render(['files' => $files, 'format' => 'html']);
        $this->assertStringContainsString('href="'.htmlspecialchars($signedUrl).'"', $html);

        $document = new \DOMDocument();
        $this->assertTrue($document->loadHTML($html));

        $link = $document->getElementsByTagName('a')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $link);
        $this->assertTrue($signer->checkRequest(Request::create($link->getAttribute('href'))));

        $text = $template->render(['files' => $files, 'format' => 'text']);
        $this->assertSame(1, preg_match('/\]\(([^)]+)\)/', $text, $matches));
        $this->assertTrue($signer->checkRequest(Request::create($matches[1])));
        $this->assertSame($signedUrl, $matches[1]);
    }
}
