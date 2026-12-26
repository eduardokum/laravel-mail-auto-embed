<?php

namespace Eduardokum\LaravelMailAutoEmbed\Embedder;

use Eduardokum\LaravelMailAutoEmbed\Models\EmbeddableEntity;
use Exception;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Swift_EmbeddedFile;
use Swift_Message;
use Symfony\Component\Mime\Email;

class AttachmentEmbedder extends Embedder
{
    /**
     * @var  Swift_Message
     */
    protected $swiftMessage;

    /**
     * @var  Email
     */
    protected $symfonyMessage;

    /**
     * @param Swift_Message $message
     *
     * @return AttachmentEmbedder
     * @throws Exception
     */
    public function setSwiftMessage(Swift_Message $message)
    {
        if ($this->isLaravel9()) {
            throw new Exception('Laravel 9 and greater must use symfony mailer');
        }
        $this->swiftMessage = $message;
        return $this;
    }

    /**
     * @param Email $message
     *
     * @return AttachmentEmbedder
     * @throws Exception
     */
    public function setSymfonyMessage(Email $message)
    {
        if (!$this->isLaravel9()) {
            throw new Exception('Laravel 8 and below must use swift mailer');
        }
        $this->symfonyMessage = $message;
        return $this;
    }

    /**
     * @param string $url
     *
     * @throws Exception
     */
    public function fromUrl($url)
    {
        $localFile = str_replace(url('/'), public_path(), $url);

        if (file_exists($localFile)) {
            return $this->fromPath($localFile);
        }

        if ($embeddedFromRemoteUrl = $this->fromRemoteUrl($url)) {
            return $embeddedFromRemoteUrl;
        }

        return $url;
    }

    /**
     * @param $path
     *
     * @return string
     * @throws Exception
     */
    public function fromPath($path)
    {
        return $this->embed(file_get_contents($path), basename($path), mime_content_type($path));
    }

    /**
     * @param string $base64
     *
     * @return string
     * @throws Exception
     */
    public function fromBase64($base64)
    {
        $data = explode(',', $base64);
        $type = explode(';', explode(':', $data[0])[1])[0];
        $content = base64_decode($data[1]);
        $name = Str::random();

        return $this->embed($content, $name, $type);
    }

    /**
     * @param EmbeddableEntity $entity
     *
     * @return string
     * @throws Exception
     */
    public function fromEntity(EmbeddableEntity $entity)
    {
        return $this->embed($entity->getRawContent(), $entity->getFileName(), $entity->getMimeType());
    }

    /**
     * @param string $url
     *
     * @throws Exception
     */
    public function fromRemoteUrl($url)
    {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            $hashName = implode('_', [
                'laravel-mail-auto-embed',
                hash('sha256', $url)
            ]);

            if (config('mail-auto-embed.curl.cache', false) && $file = Cache::get($hashName)) {
                return $this->embed($file['content'], $file['name'], $file['type']);
            }

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $raw = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            if (PHP_MAJOR_VERSION < 8) {
                curl_close($ch);
            }

            if ($httpcode == 200) {
                $pathInfo = pathinfo($url);

                $queryStr = parse_url($url, PHP_URL_QUERY) ?: '';
                parse_str($queryStr ?? '', $queryParams);
                $basename = $queryParams['basename'] ?? $pathInfo['basename'];

                if (config('mail-auto-embed.curl.cache', false)) {
                    Cache::put($hashName, [
                        'content' => $raw,
                        'name' => $basename,
                        'type' => $contentType
                    ], config('mail-auto-embed.curl.cache_ttl', 3600));
                }

                return $this->embed($raw, $basename, $contentType);
            }
        }
        return $url;
    }

    /**
     * @param $body
     * @param $name
     * @param $type
     *
     * @return string
     * @throws Exception
     */
    protected function embed($body, $name, $type)
    {
        if ($this->isLaravel9() && !empty($this->symfonyMessage)) {
            if (gettype($name) !== 'string') {
                $name = Str::random();
            }

            if ($this->isNameTaken($name, $body)) {
                // Symfony finds the image by its name, so another file needs another name.
                $info = pathinfo($name);
                $name = $info['filename'] . '-' . md5($body) . (isset($info['extension']) ? '.' . $info['extension'] : '');
            }

            $this->symfonyMessage->embed($body, $name, $type);
            return "cid:$name";
        }

        if (!$this->isLaravel9() && !empty($this->swiftMessage)) {
            return $this->swiftMessage->embed(
                new Swift_EmbeddedFile(
                    $body,
                    $name,
                    $type
                )
            );
        }

        throw new Exception('No message defined');
    }

    /**
     * Checks if the message already has another file with this name.
     *
     * @param  string  $name
     * @param  string  $body
     * @return bool
     */
    private function isNameTaken($name, $body)
    {
        foreach ($this->symfonyMessage->getAttachments() as $part) {
            $headers = $part->getPreparedHeaders();

            if ($headers->getHeaderParameter('Content-Disposition', 'filename') !== $name) {
                continue;
            }

            if ($headers->getHeaderBody('Content-Disposition') !== 'inline' || $part->getBody() !== $body) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return bool
     */
    private function isLaravel9()
    {
        return version_compare(Application::VERSION, '9.0.0', '>=');
    }
}
