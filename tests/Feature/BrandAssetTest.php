<?php

namespace Tests\Feature;

use App\Support\BrandAsset;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Versioned /brand/ URLs, so Hostinger's CDN never serves an old copy of a replaced image. */
class BrandAssetTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = public_path('brand/zz-test');
        File::ensureDirectoryExists($this->dir);
        File::delete(BrandAsset::manifestPath());
        BrandAsset::flush();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        File::delete(BrandAsset::manifestPath());
        BrandAsset::flush();
        parent::tearDown();
    }

    private function md5(string $relative): string
    {
        return substr(md5_file(public_path($relative)), 0, 8);
    }

    public function test_brand_files_get_the_content_hash_in_their_name(): void
    {
        $this->assertSame('/brand/tunaazul/mural.'.$this->md5('brand/tunaazul/mural.jpg').'.jpg', BrandAsset::url('/brand/tunaazul/mural.jpg'));
        $this->assertSame('/brand/santahamburguesa/menu/san-pancho.'.$this->md5('brand/santahamburguesa/menu/san-pancho.webp').'.webp',
            BrandAsset::url('/brand/santahamburguesa/menu/san-pancho.webp'));

        foreach (['/brand/tunaazul/nope.jpg', '/brand/tunaazul/../../.env', '/storage/brand/tunaazul/hero-abc.webp',
            'https://menu.tunaazul.mx/x.png', '/brand/tunaazul/mural.jpg?x=1', '', null] as $same) {
            $this->assertSame($same, BrandAsset::url($same));
        }
        $this->assertSame(['a' => ['b' => BrandAsset::url('/brand/tunaazul/mural.jpg'), 'n' => 3]],
            BrandAsset::urls(['a' => ['b' => '/brand/tunaazul/mural.jpg', 'n' => 3]]));
    }

    public function test_tap_page_links_versioned_files_and_they_are_served(): void
    {
        $this->seed(DatabaseSeeder::class);
        $mural = BrandAsset::url('/brand/tunaazul/mural.jpg');
        $this->get('/tunaazul')->assertOk()
            ->assertSee('src="'.$mural.'"', false)
            ->assertDontSee('src="/brand/tunaazul/mural.jpg"', false);

        $response = $this->get($mural)->assertOk();
        $this->assertSame(file_get_contents(public_path('brand/tunaazul/mural.jpg')), $response->baseResponse->getFile()->getContent());
        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));

        $this->get('/brand/tunaazul/nope.12345678.jpg')->assertNotFound();
        $this->get('/brand/tunaazul/..%2F..%2F.env.12345678.x')->assertNotFound();
    }

    public function test_new_content_means_a_new_url(): void
    {
        file_put_contents("{$this->dir}/logo.png", 'one');
        $first = BrandAsset::url('/brand/zz-test/logo.png');
        $this->assertSame('/brand/zz-test/logo.'.substr(md5('one'), 0, 8).'.png', $first);

        file_put_contents("{$this->dir}/logo.png", 'second');
        BrandAsset::flush();   // a new request
        $this->assertSame('/brand/zz-test/logo.'.substr(md5('second'), 0, 8).'.png', BrandAsset::url('/brand/zz-test/logo.png'));
    }

    public function test_manifest_is_used_while_the_file_is_unchanged(): void
    {
        file_put_contents("{$this->dir}/logo.png", 'one');
        $this->artisan('tap:assets')->assertSuccessful();
        $manifest = require BrandAsset::manifestPath();
        $this->assertSame(substr(md5('one'), 0, 8), $manifest['brand/zz-test/logo.png'][2]);
        $this->assertArrayHasKey('brand/tunaazul/mural.jpg', $manifest);

        // Prove the manifest is read: a made-up hash for the same size + mtime is what url() returns.
        $manifest['brand/zz-test/logo.png'][2] = 'abcdef12';
        file_put_contents(BrandAsset::manifestPath(), '<?php return '.var_export($manifest, true).";\n");
        BrandAsset::flush();
        $this->assertSame('/brand/zz-test/logo.abcdef12.png', BrandAsset::url('/brand/zz-test/logo.png'));

        // A file changed after the release (other size or mtime) is hashed again.
        file_put_contents("{$this->dir}/logo.png", 'changed!');
        touch("{$this->dir}/logo.png", time() + 5);
        clearstatcache();
        BrandAsset::flush();
        $this->assertSame('/brand/zz-test/logo.'.substr(md5('changed!'), 0, 8).'.png', BrandAsset::url('/brand/zz-test/logo.png'));
    }
}
