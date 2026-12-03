<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Notifications\ApplicationStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusLamaranController extends Controller
{
    public function update(Request $request, Application $application)
    {
        $previousStatus = (string) $application->status;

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
            DB::table('job_listings')
                ->where('id', $application->job_listing_id)
                ->lockForUpdate()
                ->first();

            $currentApplication = Application::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCurrentStatus = (string) $currentApplication->status;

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

            $currentApplication->status = $status;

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

                // Buat pesan undangan setelah jadwal wawancara disimpan.
                if ($hasInterviewSchedule) {
                    $this->createStatusMessage(
                        $currentApplication,
                        'interview'
                    );
                } elseif ($previousCurrentStatus !== 'interview') {
                    // Status wawancara sudah dipilih, tetapi jadwal belum lengkap.
                    // Pesan undangan dibuat setelah jadwal dilengkapi.
                }

                return;
            }

            // Kosongkan jadwal jika status bukan wawancara.
            $currentApplication->interview_date = null;
            $currentApplication->interview_time = null;
            $currentApplication->interview_start_time = null;
            $currentApplication->interview_end_time = null;
            $currentApplication->meeting_type = null;
            $currentApplication->interview_location = null;
            $currentApplication->interview_notes = null;

            $currentApplication->save();

            // Simpan pesan ketika status lamaran benar-benar berubah.
            if ($previousCurrentStatus !== $status) {
                $this->createStatusMessage(
                    $currentApplication,
                    $status,
                    $data['rejection_note'] ?? null
                );
            }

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

                        // Buat pesan untuk kandidat yang otomatis ditolak.
                        $this->createStatusMessage(
                            $other,
                            'rejected',
                            $other->rejection_note
                        );
                    }
                }
            }
        });

        $application->refresh();

        // Notifikasi lama tetap dikirim kepada kandidat.
        $this->sendStatusNotification(
            $application,
            $previousStatus
        );

        if ($status === 'interview' && !$hasInterviewSchedule) {
            return redirect()
                ->route('recruiter.pelamar.show', $application)
                ->with(
                    'success',
                    'Status berhasil diubah. Silakan lengkapi jadwal wawancara.'
                )
                ->with('open_interview_modal', true);
        }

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
     * Membuat pesan otomatis berdasarkan status lamaran.
     */
    private function createStatusMessage(
        Application $application,
        string $status,
        ?string $rejectionNote = null
    ): void {
        $application->loadMissing('jobListing');

        $jobTitle = $application->jobListing?->title
            ?? 'Lowongan Pekerjaan';

        $statusLabels = [
            'Diproses' => 'Diproses',
            'pending' => 'Menunggu',
            'viewed' => 'Telah Dilihat',
            'review' => 'Sedang Ditinjau',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];

        if ($status === 'interview') {
            $date = $application->interview_date?->format('d-m-Y');
            $startTime = $application->interview_start_time;
            $endTime = $application->interview_end_time;

            $meetingType = $application->meeting_type === 'online'
                ? 'Online'
                : 'Offline';

            $title = 'Undangan Wawancara';

            $body = "Kamu mendapatkan undangan wawancara untuk posisi {$jobTitle}. "
                . "Wawancara akan dilaksanakan pada {$date}, "
                . "pukul {$startTime} - {$endTime}. "
                . "Metode wawancara: {$meetingType}. "
                . "Lokasi atau tautan: {$application->interview_location}.";

            if ($application->interview_notes) {
                $body .= ' Catatan: ' . $application->interview_notes;
            }

            $messageType = 'interview_invitation';

            $metadata = [
                'interview_date' => $application->interview_date?->format('Y-m-d'),
                'interview_start_time' => $startTime,
                'interview_end_time' => $endTime,
                'meeting_type' => $application->meeting_type,
                'interview_location' => $application->interview_location,
                'interview_notes' => $application->interview_notes,
            ];
        } else {
            $statusLabel = $statusLabels[$status] ?? $status;

            $title = match ($status) {
                'accepted' => 'Lamaran Diterima',
                'rejected' => 'Informasi Penolakan Lamaran',
                default => 'Pembaruan Status Lamaran',
            };

            $body = "Status lamaran kamu untuk posisi {$jobTitle} "
                . "telah diperbarui menjadi {$statusLabel}.";

            if ($status === 'rejected' && $rejectionNote) {
                $body .= ' Keterangan: ' . $rejectionNote;
            }

            $messageType = 'status_update';

            $metadata = [
                'status' => $status,
                'status_label' => $statusLabel,
                'rejection_note' => $rejectionNote,
            ];
        }

        ApplicationMessage::create([
            'application_id' => $application->id,
            'sender_type' => 'recruiter',
            'message_type' => $messageType,
            'title' => $title,
            'body' => $body,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Mengirim notifikasi perubahan status kepada kandidat.
     */
    private function sendStatusNotification(
        Application $application,
        string $previousStatus
    ): void {
        if ($previousStatus === (string) $application->status) {
            return;
        }

        $application->loadMissing('applicant');

        $application->applicant?->notify(
            new ApplicationStatusNotification(
                $application,
                $previousStatus
            )
        );
    }
}
