<?php

namespace Tests\Feature;

use App\Models\BankSoal;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
class ExamSessionMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_answer_count_ignores_empty_answer_records(): void
    {
        $this->seedRoles();
        $teacher = $this->createUser('guru-monitoring', 2);
        $student = $this->createUser('siswa-monitoring', 3);
        $subject = Subject::create([
            'nama_mapel' => 'Matematika',
            'guru_id' => $teacher->id,
        ]);
        $bank = BankSoal::create([
            'nama_bank' => 'Paket Monitoring',
            'subject_id' => $subject->id,
            'guru_id' => $teacher->id,
        ]);
        $exam = Exam::create([
            'nama_ujian' => 'Ujian Monitoring',
            'target_kelas' => '7A',
            'subject_id' => $subject->id,
        ]);
        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'status_siswa' => 'pengerjaan',
        ]);
        $answeredQuestion = $this->createQuestion($bank, $subject);
        $unansweredQuestion = $this->createQuestion($bank, $subject);

        ExamAnswer::create([
            'session_id' => $session->id,
            'question_id' => $answeredQuestion->id,
            'jawaban_siswa' => 'A',
        ]);
        ExamAnswer::create([
            'session_id' => $session->id,
            'question_id' => $unansweredQuestion->id,
            'jawaban_siswa' => null,
        ]);

        $monitoredSession = ExamSession::withCount('answeredAnswers as answers_count')->findOrFail($session->id);

        $this->assertSame(1, $monitoredSession->answers_count);
    }

    public function test_completed_exam_heartbeat_returns_result_notification_without_changing_timer(): void
    {
        $this->seedRoles();
        $student = $this->createUser('siswa-force-submit', 3);
        $exam = Exam::create([
            'nama_ujian' => 'Ujian Force Submit',
            'target_kelas' => '7A',
        ]);
        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'status_siswa' => 'selesai',
            'sisa_waktu' => 120,
        ]);

        $this->actingAs($student)
            ->postJson(route('siswa.exam.update_timer', $exam), ['sisa_waktu' => 90])
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('redirect', route('siswa.exam.result', $exam))
            ->assertJsonPath('message', 'Sesi ujian telah selesai. Anda akan diarahkan ke halaman hasil.');

        $this->assertDatabaseHas('exam_sessions', [
            'id' => $session->id,
            'sisa_waktu' => 120,
        ]);
    }

    private function seedRoles(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'nama_role' => 'admin'],
            ['id' => 2, 'nama_role' => 'guru'],
            ['id' => 3, 'nama_role' => 'siswa'],
        ]);
    }

    private function createUser(string $username, int $roleId): User
    {
        return User::create([
            'username' => $username,
            'nama_lengkap' => $username,
            'kelas' => '7A',
            'password' => 'password',
            'role_id' => $roleId,
            'status_blokir' => '0',
        ]);
    }

    private function createQuestion(BankSoal $bank, Subject $subject): Question
    {
        return Question::create([
            'bank_soal_id' => $bank->id,
            'subject_id' => $subject->id,
            'pertanyaan' => 'Contoh soal',
        ]);
    }
}
