<?php

namespace Eduardokum\LaravelMailAutoEmbed\Tests\Embedder;

use Eduardokum\LaravelMailAutoEmbed\Embedder\AttachmentEmbedder;
use Eduardokum\LaravelMailAutoEmbed\Tests\fixtures\PictureEntity;
use Eduardokum\LaravelMailAutoEmbed\Tests\TestCase;
use Swift_EmbeddedFile;
use Swift_Message;

class AttachmentEmbedderTest extends TestCase
{
    public function testOkAttachment(){
        $this->assertTrue(true);
    }

    /**
     * @test
     */
    public function testRemoteUrlUsesTheConfiguredTimeout()
    {
        config(['mail-auto-embed.curl.timeout' => 1]);

        // Accepts the connection, but never answers.
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $url = 'http://' . stream_socket_get_name($server, false) . '/image.png';

        $start = microtime(true);
        $result = (new AttachmentEmbedder())->fromRemoteUrl($url);
        $duration = microtime(true) - $start;

        fclose($server);

        $this->assertSame($url, $result);
        $this->assertLessThan(5, $duration);
    }
//    /** @var Swift_Message */
//    private $message;
//
//    /** @var AttachmentEmbedder */
//    private $embedder;
//
//    /**
//     * @before
//     * @return void
//     */
//    protected function setUpEmbedder()
//    {
//        $this->message = new Swift_Message();
//        $this->embedder = new AttachmentEmbedder($this->message);
//    }
//
//    /**
//     * @return int
//     */
//    private function getEmbeddedFilesCount()
//    {
//        return collect($this->message->getChildren())
//            ->filter(
//                function ($item) {
//                    return $item instanceof Swift_EmbeddedFile;
//                }
//            )
//            ->count();
//    }
//
//    /**
//     * @test
//     */
//    public function testLocalConversion()
//    {
//        $result = $this->embedder->fromUrl('http://localhost/test.png');
//
//        $this->assertStringStartsWith('cid:', $result);
//
//        $this->assertEquals(1, $this->getEmbeddedFilesCount());
//    }
//
//    /**
//     * @test
//     */
//    public function testEntityConversion()
//    {
//        $picture = new PictureEntity();
//
//        $result = $this->embedder->fromEntity($picture);
//
//        $this->assertStringStartsWith('cid:', $result);
//
//        $this->assertEquals(1, $this->getEmbeddedFilesCount());
//    }
//
//    /**
//     * @test
//     */
//    public function testRemoteUrl()
//    {
//        $result = $this->embedder->fromRemoteUrl('https://via.placeholder.com/1');
//
//        $this->assertStringStartsWith('cid:', $result);
//
//        $this->assertEquals(1, $this->getEmbeddedFilesCount());
//    }
}
