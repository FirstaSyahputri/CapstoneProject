<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Notifications\ApplicationStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusLamaranController extends Controller
{
    public function update(Request $request, Application $application)
    {
        // Simpan status sebelumnya sebelum diperbarui.
        $previousStatus = (string) $application->status;

        // Aturan dasar perubahan status.
        $rules = [
            'status' => [
                'required',
                Rule::in([
                    'Diproses',
                    'pending',
                    'viewed',
                    'review',
                    'interview',
                    'accepted',
                    'rejected',
                ]),
            ],
            'rejection_note' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];

        // Periksa apakah form mengirimkan jadwal wawancara.
        $hasInterviewSchedule = $request->has('interview_date')
            || $request->has('interview_start_time')
            || $request->has('interview_end_time')
            || $request->has('interview_location')
            || $request->has('meeting_type');

        if ($request->status === 'interview' && $hasInterviewSchedule) {
            $rules = array_merge($rules, [
                'interview_date' => [
                    'required',
                    'date',
                    'after_or_equal:today',
                ],
                'interview_start_time' => [
                    'required',
                    'date_format:H:i',
                ],
                'interview_end_time' => [
                    'required',
                    'date_format:H:i',
                    'after:interview_start_time',
                ],
                'meeting_type' => [
                    'required',
                    Rule::in(['offline', 'online']),
                ],
                'interview_location' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'interview_notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ]);
        }

        $data = $request->validate($rules);

        $status = $data['status'];
        $now = now();

        DB::transaction(function () use (
            $application,
            $data,
            $status,
            $hasInterviewSchedule,
            $now
        ) {
            // Kunci data lowongan agar perubahan status tetap konsisten.
            DB::table('job_listings')
                ->where('id', $application->job_listing_id)
                ->lockForUpdate()
                ->first();

            // Ambil data lamaran yang sedang diperbarui.
            $currentApplication = Application::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Periksa apakah lowongan sudah memiliki pelamar diterima.
            if ($status === 'accepted') {
                $otherAccepted = Application::where(
                    'job_listing_id',
                    $currentApplication->job_listing_id
                )
                    ->where('id', '!=', $currentApplication->id)
                    ->where('status', 'accepted')
                    ->exists();

                if ($otherAccepted) {
                    throw ValidationException::withMessages([
                        'status' => 'Lowongan ini sudah memiliki pelamar yang diterima.',
                    ]);
                }
            }

            // Perbarui status lamaran.
            $currentApplication->status = $status;

            // Catat waktu perubahan status.
            if ($status === 'viewed' && !$currentApplication->viewed_at) {
                $currentApplication->viewed_at = $now;
            }

            if ($status === 'review' && !$currentApplication->reviewed_at) {
                $currentApplication->reviewed_at = $now;
            }

            if ($status === 'accepted') {
                if (!$currentApplication->accepted_at) {
                    $currentApplication->accepted_at = $now;
                }

                $currentApplication->rejected_at = null;
                $currentApplication->rejection_note = null;
            }

            if ($status === 'rejected') {
                if (!$currentApplication->rejected_at) {
                    $currentApplication->rejected_at = $now;
                }

                $currentApplication->accepted_at = null;
                $currentApplication->rejection_note =
                    $data['rejection_note'] ?? null;
            }

            // Simpan jadwal wawancara jika status interview.
            if ($status === 'interview') {
                if ($hasInterviewSchedule) {
                    $currentApplication->interview_date =
                        $data['interview_date'];

                    $currentApplication->interview_start_time =
                        $data['interview_start_time'];

                    $currentApplication->interview_end_time =
                        $data['interview_end_time'];

                    $currentApplication->interview_time =
                        $data['interview_start_time'];

                    $currentApplication->meeting_type =
                        $data['meeting_type'];

                    $currentApplication->interview_location =
                        $data['interview_location'];

                    $currentApplication->interview_notes =
                        $data['interview_notes'] ?? null;
                }

                $currentApplication->save();

                return;
            }

            // Kosongkan jadwal wawancara jika status bukan interview.
            $currentApplication->interview_date = null;
            $currentApplication->interview_time = null;
            $currentApplication->interview_start_time = null;
            $currentApplication->interview_end_time = null;
            $currentApplication->meeting_type = null;
            $currentApplication->interview_location = null;
            $currentApplication->interview_notes = null;

            $currentApplication->save();

            // Jika pelamar diterima, tolak pelamar lainnya.
            if ($status === 'accepted') {
                $otherApplications = Application::where(
                    'job_listing_id',
                    $currentApplication->job_listing_id
                )
                    ->where('id', '!=', $currentApplication->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($otherApplications as $other) {
                    if ($other->status === 'accepted') {
                        continue;
                    }

                    if ($other->status !== 'rejected') {
                        $other->status = 'rejected';
                        $other->rejected_at = $now;
                        $other->rejection_note =
                            'Lowongan telah menerima pelamar lain.';
                        $other->save();
                    }
                }
            }
        });

        // Perbarui data lamaran setelah transaksi selesai.
        $application->refresh();

        // Kirim notifikasi jika status berubah.
        $this->sendStatusNotification(
            $application,
            $previousStatus
        );

        // Jika status interview belum memiliki jadwal,
        // tampilkan form untuk melengkapi jadwal wawancara.
        if ($status === 'interview' && !$hasInterviewSchedule) {
            return redirect()
                ->route('recruiter.pelamar.show', $application)
                ->with(
                    'success',
                    'Status berhasil diubah. Silakan lengkapi jadwal wawancara.'
                )
                ->with('open_interview_modal', true);
        }

        // Pesan keberhasilan berdasarkan status.
        $message = match ($status) {
            'accepted' => 'Pelamar berhasil diterima. Pelamar lainnya otomatis ditolak.',
            'rejected' => 'Lamaran berhasil ditolak.',
            'interview' => 'Status dan jadwal wawancara berhasil disimpan.',
            default => 'Status lamaran berhasil diperbarui.',
        };

        return redirect()
            ->route('recruiter.pelamar.show', $application)
            ->with('success', $message);
    }

    /**
     * Mengirim notifikasi perubahan status kepada kandidat.
     */
    private function sendStatusNotification(
        Application $application,
        string $previousStatus
    ): void {
        // Hindari notifikasi jika status tidak berubah.
        if ($previousStatus === (string) $application->status) {
            return;
        }

        // Ambil data kandidat.
        $application->loadMissing('applicant');

        // Kirim notifikasi ke kandidat.
        $application->applicant?->notify(
            new ApplicationStatusNotification(
                $application,
                $previousStatus
            )
        );
    }
}
