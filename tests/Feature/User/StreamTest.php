<?php

namespace Tests\Feature\User;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StreamTest extends TestCase
{
    use RefreshDatabase;

    private const string SOURCE = 'http://93.184.216.34/live';

    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['inertia.ssr.enabled' => false]);
        $this->actingAs(User::factory()->create());
        $this->channel = Channel::factory()->create(['pricing' => ChannelPricing::Free, 'stream_url' => self::SOURCE.'/main.m3u8']);
    }

    private function streamUrl(): string
    {
        $props = $this->get("/user/live/{$this->channel->id}")->inertiaProps();
        $this->assertStringNotContainsString('93.184.216.34', json_encode($props));

        return $props['channel']['stream_url'];
    }

    /**
     * @return list<string>
     */
    private function ownUrls(TestResponse $playlist): array
    {
        preg_match_all('#/user/stream\?t=[\w-]+#', $playlist->assertOk()->assertDontSee('93.184.216.34')->content(), $matches);

        return $matches[0];
    }

    public function test_viewer_gets_the_video_without_learning_the_source(): void
    {
        Http::fake([
            self::SOURCE.'/main.m3u8' => Http::response("#EXTM3U\n#EXT-X-MEDIA:TYPE=AUDIO,GROUP-ID=\"a\",URI=\"audio.m3u8\"\n#EXT-X-STREAM-INF:BANDWIDTH=1\nhd/index.m3u8\n"),
            self::SOURCE.'/hd/index.m3u8' => Http::response("#EXTM3U\n## from 93.184.216.34\n#EXT-X-KEY:METHOD=AES-128,URI=\"/key\"\n#EXTINF:6.0,http://93.184.216.34\nhttp://93.184.216.34/live/1.ts?a=b\n"),
            'http://93.184.216.34/key' => Http::response('secret-key', headers: ['Content-Type' => 'text/html']),
            self::SOURCE.'/1.ts?a=b' => Http::response('video', 206, ['Content-Type' => 'video/mp2t', 'Content-Range' => 'bytes 0-4/9']),
        ]);

        [, $variant] = $this->ownUrls($this->get($this->streamUrl()));
        [$key, $segment] = $this->ownUrls($this->get($variant)->assertSee('#EXTINF:6.0,', false));

        $this->assertSame('secret-key', $this->get($key)->assertHeader('Content-Type', 'application/octet-stream')->streamedContent());
        $response = $this->get($segment, ['Range' => 'bytes=0-4'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-4/9');
        $this->assertSame('video', $response->streamedContent());
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Range', 'bytes=0-4'));
    }

    public function test_the_same_address_keeps_the_same_token(): void
    {
        $this->assertSame($this->streamUrl(), $this->streamUrl());
    }

    public function test_link_only_works_for_the_viewer_it_was_made_for(): void
    {
        Http::fake(['*' => Http::response("#EXTM3U\n")]);
        $url = $this->streamUrl();
        $this->get($url)->assertOk();

        $this->get('/user/stream')->assertForbidden();
        $this->get(substr($url, 0, -3).'AAA')->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $this->post('/logout');
        $this->get($url)->assertUnauthorized();
    }

    public function test_link_expires(): void
    {
        $url = $this->streamUrl();
        $this->travel(25)->hours();

        $this->get($url)->assertForbidden();
    }

    public function test_link_stops_when_the_viewer_may_no_longer_watch(): void
    {
        $url = $this->streamUrl();

        $this->channel->update(['pricing' => ChannelPricing::Paid]);
        $this->get($url)->assertForbidden();

        $this->channel->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
    }

    public function test_private_servers_are_never_asked(): void
    {
        Http::fake([
            self::SOURCE.'/main.m3u8' => Http::response(status: 302, headers: ['Location' => 'http://169.254.169.254/secret']),
            self::SOURCE.'/other.m3u8' => Http::response("#EXTM3U\n#EXTINF:6,\nhttp://127.0.0.1/1.ts\n#EXTINF:6,\nfile:///etc/passwd\n"),
        ]);
        $this->get($this->streamUrl())->assertStatus(502);

        $this->channel->update(['stream_url' => self::SOURCE.'/other.m3u8']);

        foreach ($this->ownUrls($this->get($this->streamUrl())) as $url) {
            $this->get($url)->assertStatus(502);
        }

        Http::assertSentCount(2);
    }

    public function test_redirect_changes_where_the_pieces_come_from(): void
    {
        Http::fake([
            self::SOURCE.'/main.m3u8' => Http::response(status: 302, headers: ['Location' => 'http://93.184.216.35/cdn/a.m3u8']),
            'http://93.184.216.35/cdn/a.m3u8' => Http::response("#EXTM3U\n#EXTINF:6,\n1.ts\n"),
            'http://93.184.216.35/cdn/1.ts' => Http::response('video'),
        ]);

        [$segment] = $this->ownUrls($this->get($this->streamUrl()));
        $this->assertSame('video', $this->get($segment)->streamedContent());
    }

    public function test_something_else_than_a_playlist_is_refused(): void
    {
        Http::fake(['*' => Http::response('<html></html>')]);

        $this->get($this->streamUrl())->assertStatus(502);
    }
}
