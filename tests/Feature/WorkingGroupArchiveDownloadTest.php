<?php

namespace Tests\Feature;

use App\Models\AccreditationGroup;
use App\Models\User;
use App\Models\WorkingGroup;
use App\Services\WorkingGroupArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkingGroupArchiveDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_archive_uses_a_download_page_and_returns_small_ranges(): void
    {
        $workingGroup = $this->workingGroup();
        $archivePath = tempnam(sys_get_temp_dir(), 'filex-test-archive-');
        $this->assertNotFalse($archivePath);

        $stream = fopen($archivePath, 'w');
        $this->assertNotFalse($stream);
        ftruncate($stream, 65 * 1024 * 1024);
        fclose($stream);

        try {
            $this->mock(WorkingGroupArchiveService::class)
                ->shouldReceive('create')
                ->times(3)
                ->andReturn($archivePath);

            $this->actingAs(User::factory()->create(['role' => 'admin']));
            $url = route('working-groups.archive.download', $workingGroup);

            $this->get('/admin/verifikasi-dokumen')
                ->assertOk()
                ->assertSee('archiveChunkSize')
                ->assertDontSee('working-group-archive-download.js')
                ->assertSee('data-archive-download');

            $this->get($url)
                ->assertOk()
                ->assertSee('Unduh arsip PMKP')
                ->assertSee('data-archive-download')
                ->assertSee('archiveChunkSize')
                ->assertDontSee('working-group-archive-download.js');

            $this->get($url.'?manifest=1')
                ->assertOk()
                ->assertJsonPath('name', 'PMKP.zip')
                ->assertJsonPath('size', 65 * 1024 * 1024);

            $this->get($url, ['Range' => 'bytes=0-7'])
                ->assertStatus(206)
                ->assertHeader('Content-Range', 'bytes 0-7/'.(65 * 1024 * 1024))
                ->assertHeader('Content-Length', '8');
        } finally {
            @unlink($archivePath);
        }
    }

    public function test_inactive_user_cannot_request_an_archive_manifest(): void
    {
        $workingGroup = $this->workingGroup();
        $this->actingAs(User::factory()->create(['is_active' => false]));

        $this->get(route('working-groups.archive.download', $workingGroup).'?manifest=1')
            ->assertForbidden();
    }

    private function workingGroup(): WorkingGroup
    {
        $group = AccreditationGroup::create(['code' => 'MANAJEMEN', 'name' => 'Manajemen']);

        return WorkingGroup::create([
            'accreditation_group_id' => $group->id,
            'code' => 'PMKP',
            'name' => 'PMKP',
        ]);
    }
}
