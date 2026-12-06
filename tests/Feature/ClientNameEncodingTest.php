<?php

namespace Jiannius\Filesystem\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Jiannius\Filesystem\Models\File;
use Jiannius\Filesystem\Tests\TestCase;

/**
 * MySQL refuses a non-UTF-8 string in a utf8mb4 column (error 1366). The suite runs on
 * sqlite, which accepts any bytes, so these tests assert the stored value is valid UTF-8
 * instead of waiting for the database to throw.
 */
class ClientNameEncodingTest extends TestCase
{
    public function test_latin1_client_name_is_stored_as_valid_utf8(): void
    {
        Storage::fake('local');

        $upload = UploadedFile::fake()->createWithContent("r\xE9sum\xE9.pdf", "%PDF-1.4\n%%EOF\n");

        $file = File::storeUpload($upload, '', 'private');

        $this->assertSame(1, File::query()->count());
        $this->assertTrue(mb_check_encoding($file->name, 'UTF-8'));
        $this->assertSame('r?sum?.pdf', $file->name);
        $this->assertSame('pdf', $file->extension);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_non_utf8_extension_is_stored_as_valid_utf8_and_in_the_path(): void
    {
        Storage::fake('local');

        $upload = UploadedFile::fake()->createWithContent("report.p\xE9f", 'content');

        $file = File::storeUpload($upload, '', 'private');

        $this->assertTrue(mb_check_encoding($file->extension, 'UTF-8'));
        $this->assertTrue(mb_check_encoding($file->path, 'UTF-8'));
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_random_bytes_as_client_name_are_stored_as_valid_utf8(): void
    {
        Storage::fake('local');

        $upload = UploadedFile::fake()->createWithContent("\xFF\xFE\xC3\x28\x80.\xFF", 'content');

        $file = File::storeUpload($upload, '', 'private');

        $this->assertTrue(mb_check_encoding($file->name, 'UTF-8'));
        $this->assertTrue(mb_check_encoding($file->extension, 'UTF-8'));
        $this->assertNotSame('', $file->name);
    }

    public function test_the_hook_cleans_a_name_that_does_not_go_through_store_upload(): void
    {
        $file = File::create(['name' => "caf\xE9", 'mime' => 'text/plain']);

        $this->assertTrue(mb_check_encoding($file->fresh()->name, 'UTF-8'));
        $this->assertSame('caf?', $file->fresh()->name);
    }

    public function test_the_hook_cleans_a_name_on_update(): void
    {
        $file = File::create(['name' => 'ok.txt', 'mime' => 'text/plain']);

        $file->update(['name' => "caf\xE9.txt"]);

        $this->assertTrue(mb_check_encoding($file->fresh()->name, 'UTF-8'));
    }

    #[DataProvider('validNames')]
    public function test_valid_utf8_names_are_stored_unchanged(string $name, string $extension): void
    {
        Storage::fake('local');

        $upload = UploadedFile::fake()->createWithContent($name, 'content');

        $file = File::storeUpload($upload, '', 'private');

        $this->assertSame($name, $file->name);
        $this->assertSame($extension, $file->extension);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validNames(): array
    {
        return [
            'ascii' => ['photo.jpg', 'jpg'],
            'chinese' => ['简历.pdf', 'pdf'],
            'arabic' => ['سيرة_ذاتية.pdf', 'pdf'],
            'emoji' => ['party 🎉.png', 'png'],
            'latin accents' => ['résumé.pdf', 'pdf'],
        ];
    }

    public function test_an_empty_name_falls_back_to_file_with_the_extension(): void
    {
        $file = File::create(['name' => '', 'extension' => 'pdf', 'mime' => 'application/pdf']);

        $this->assertSame('file.pdf', $file->fresh()->name);
    }

    public function test_an_empty_name_without_an_extension_falls_back_to_file(): void
    {
        $file = File::create(['name' => '', 'mime' => 'application/pdf']);

        $this->assertSame('file', $file->fresh()->name);
    }

    public function test_a_non_latin_name_set_directly_is_kept(): void
    {
        $file = File::create(['name' => 'A video title — 视频', 'mime' => 'youtube']);

        $this->assertSame('A video title — 视频', $file->fresh()->name);
    }
}
