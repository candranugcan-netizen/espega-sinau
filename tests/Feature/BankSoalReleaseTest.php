<?php

namespace Tests\Feature;

use App\Models\BankSoal;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
class BankSoalReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_release_their_draft_bank_to_selected_classes(): void
    {
        $this->seedRoles();
        $teacher = $this->createUser('guru-rilis', 2);
        $bank = $this->createDraftBank($teacher);
        $question = $this->createQuestion($bank);

        $this->actingAs($teacher)
            ->post(route('guru.bank_soal.release', $bank), ['kelas_rilis' => ['7A', '7B']])
            ->assertRedirect(route('guru.bank_soal.index'));

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'rilis',
            'kelas_rilis' => '7A, 7B',
        ]);
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'kelas' => '7A, 7B',
        ]);
    }

    public function test_teacher_cannot_release_another_teachers_bank(): void
    {
        $this->seedRoles();
        $owner = $this->createUser('guru-pemilik-rilis', 2);
        $otherTeacher = $this->createUser('guru-lain-rilis', 2);
        $bank = $this->createDraftBank($owner);

        $this->actingAs($otherTeacher)
            ->post(route('guru.bank_soal.release', $bank), ['kelas_rilis' => ['7A']])
            ->assertForbidden();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'draft',
            'kelas_rilis' => null,
        ]);
    }

    public function test_teacher_can_return_their_released_bank_to_draft(): void
    {
        $this->seedRoles();
        $teacher = $this->createUser('guru-kembali-draft', 2);
        $bank = $this->createDraftBank($teacher);
        $bank->update(['status_rilis' => 'rilis', 'kelas_rilis' => '7A']);
        $question = $this->createQuestion($bank);
        $question->update(['kelas' => '7A']);

        $this->actingAs($teacher)
            ->post(route('guru.bank_soal.unrelease', $bank))
            ->assertRedirect(route('guru.bank_soal.index'));

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'draft',
            'kelas_rilis' => null,
        ]);
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'kelas' => null,
        ]);
    }

    public function test_teacher_cannot_return_another_teachers_bank_to_draft(): void
    {
        $this->seedRoles();
        $owner = $this->createUser('guru-pemilik-unrelease', 2);
        $otherTeacher = $this->createUser('guru-lain-unrelease', 2);
        $bank = $this->createDraftBank($owner);
        $bank->update(['status_rilis' => 'rilis', 'kelas_rilis' => '7A']);

        $this->actingAs($otherTeacher)
            ->post(route('guru.bank_soal.unrelease', $bank))
            ->assertForbidden();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'rilis',
            'kelas_rilis' => '7A',
        ]);
    }

    public function test_admin_can_release_a_draft_bank_to_selected_classes(): void
    {
        $this->seedRoles();
        $admin = $this->createUser('admin-rilis', 1);
        $teacher = $this->createUser('guru-bank-rilis', 2);
        $bank = $this->createDraftBank($teacher);
        $question = $this->createQuestion($bank);

        $this->actingAs($admin)
            ->post(route('admin.bank_soal.toggle_rilis', $bank), [
                'status' => 'rilis',
                'kelas_rilis' => ['8A'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'rilis',
            'kelas_rilis' => '8A',
        ]);
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'kelas' => '8A',
        ]);
    }

    public function test_admin_can_return_a_released_bank_to_draft(): void
    {
        $this->seedRoles();
        $admin = $this->createUser('admin-kembali-draft', 1);
        $teacher = $this->createUser('guru-bank-kembali-draft', 2);
        $bank = $this->createDraftBank($teacher);
        $bank->update(['status_rilis' => 'rilis', 'kelas_rilis' => '9A']);
        $question = $this->createQuestion($bank);
        $question->update(['kelas' => '9A']);

        $this->actingAs($admin)
            ->post(route('admin.bank_soal.toggle_rilis', $bank), ['status' => 'draft'])
            ->assertRedirect();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'draft',
            'kelas_rilis' => null,
        ]);
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'kelas' => null,
        ]);
    }

    public function test_release_requires_at_least_one_class(): void
    {
        $this->seedRoles();
        $admin = $this->createUser('admin-rilis-validasi', 1);
        $teacher = $this->createUser('guru-bank-validasi', 2);
        $bank = $this->createDraftBank($teacher);

        $this->actingAs($admin)
            ->from(route('admin.bank_soal.index'))
            ->post(route('admin.bank_soal.toggle_rilis', $bank), [
                'status' => 'rilis',
                'kelas_rilis' => [],
            ])
            ->assertSessionHasErrors('kelas_rilis');

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bank->id,
            'status_rilis' => 'draft',
            'kelas_rilis' => null,
        ]);
    }

    private function seedRoles(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'nama_role' => 'admin'],
            ['id' => 2, 'nama_role' => 'guru'],
        ]);
    }

    private function createUser(string $username, int $roleId): User
    {
        return User::create([
            'username' => $username,
            'nama_lengkap' => $username,
            'password' => 'password',
            'role_id' => $roleId,
            'status_blokir' => '0',
        ]);
    }

    private function createDraftBank(User $teacher): BankSoal
    {
        $subject = Subject::create([
            'nama_mapel' => 'Matematika',
            'guru_id' => $teacher->id,
        ]);

        return BankSoal::create([
            'nama_bank' => 'Paket Draft',
            'subject_id' => $subject->id,
            'guru_id' => $teacher->id,
            'status_rilis' => 'draft',
        ]);
    }

    private function createQuestion(BankSoal $bank): Question
    {
        return Question::create([
            'bank_soal_id' => $bank->id,
            'subject_id' => $bank->subject_id,
            'pertanyaan' => 'Contoh soal',
        ]);
    }
}
