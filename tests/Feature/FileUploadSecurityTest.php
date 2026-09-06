<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FileStorageService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Database\Seeders\DepartmentSeeder::class);
        Storage::fake(FileStorageService::DISK);
    }

    private function makeUser(string $roleSlug = 'employee'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        return User::factory()->create([
            'role_id'       => $role->id,
            'department_id' => Department::first()->id,
            'status'        => 'active',
        ]);
    }

    /** @test */
    public function valid_pdf_file_can_be_stored_securely(): void
    {
        $user = $this->makeUser();
        $ticket = Ticket::factory()->create(['created_by' => $user->id]);

        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('report.pdf', $pdfContent);
        $attachment = FileStorageService::store($file, $ticket, $user);

        $this->assertInstanceOf(Attachment::class, $attachment);
        $this->assertNotEquals('report.pdf', $attachment->stored_filename);
        $this->assertTrue(str_ends_with($attachment->stored_filename, '.pdf'));
        Storage::disk(FileStorageService::DISK)->assertExists($attachment->file_path);
    }

    /** @test */
    public function dangerous_executable_extension_is_blocked(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessageMatches('/strictly forbidden|not permitted/');

        $file = UploadedFile::fake()->createWithContent('shell.php', '<?php phpinfo(); ?>');
        FileStorageService::validateFile($file);
    }

    /** @test */
    public function exe_extension_is_blocked(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessageMatches('/strictly forbidden|not permitted/');

        $file = UploadedFile::fake()->createWithContent('malware.exe', 'MZThisIsADummyBinary');
        FileStorageService::validateFile($file);
    }

    /** @test */
    public function oversized_file_is_rejected(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessageMatches('/exceeds the maximum allowable size/');

        // 11MB file exceeds 10MB limit
        $file = UploadedFile::fake()->create('huge.pdf', 11264, 'application/pdf');
        FileStorageService::validateFile($file);
    }

    /** @test */
    public function path_traversal_filenames_are_sanitized(): void
    {
        $sanitized = FileStorageService::sanitizeFilename('../../etc/passwd');
        $this->assertStringNotContainsString('..', $sanitized);
        $this->assertStringNotContainsString('/', $sanitized);
        $this->assertStringNotContainsString('\\', $sanitized);
        $this->assertEquals('passwd', $sanitized);
    }

    /** @test */
    public function unauthorized_user_cannot_download_private_attachment(): void
    {
        $user1 = $this->makeUser('employee');
        $user2 = $this->makeUser('employee');

        $ticket = Ticket::factory()->create([
            'created_by'    => $user1->id,
            'department_id' => Department::first()->id,
        ]);

        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('secret_evidence.pdf', $pdfContent);
        $attachment = FileStorageService::store($file, $ticket, $user1);

        // User2 (different employee) attempts to download User1's ticket attachment (IDOR attempt)
        $this->actingAs($user2)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }

    /** @test */
    public function uploader_can_download_their_own_attachment(): void
    {
        $user = $this->makeUser('employee');
        $ticket = Ticket::factory()->create([
            'created_by'    => $user->id,
            'department_id' => Department::first()->id,
        ]);

        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('my_notes.pdf', $pdfContent);
        $attachment = FileStorageService::store($file, $ticket, $user);

        $response = $this->actingAs($user)
            ->get(route('attachments.download', $attachment));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}