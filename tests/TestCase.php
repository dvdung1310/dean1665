<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        if (($guard ?? config('auth.defaults.guard')) === 'web') {
            $this->withSession(['staff_otp_user' => $user->getAuthIdentifier()]);
        }

        return parent::actingAs($user, $guard);
    }

    /** Thẩm định Hợp lệ cho các dự án để được đưa vào chấm. */
    protected function markProjectsValid(\App\Models\Competition $competition, int ...$projectIds): void
    {
        foreach ($projectIds as $id) {
            \App\Models\ProjectReview::updateOrCreate(['competition_id' => $competition->id, 'project_id' => $id], ['decision' => 'valid', 'reviewed_at' => now()]);
        }
    }

    /**
     * Logs in an officer account (cán bộ nộp bài) with the given audiences/unit and, unless disabled,
     * a saved registration letter. Fake the 'local' disk first.
     */
    protected function actingAsOfficer(array $attributes = [], bool $withLetter = true): \App\Models\Submitter
    {
        $account = \App\Models\Submitter::create($attributes + [
            'name' => 'Cán bộ A', 'position' => 'Giáo viên', 'email' => 'officer'.uniqid().'@example.com',
            'phone' => '0912345678', 'password' => 'secret123',
        ]);
        if ($withLetter) {
            $path = "submitters/{$account->id}/registration-letter/letter.pdf";
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, "%PDF-1.4
%%EOF");
            $account->update(['registration_letter_path' => $path, 'registration_letter_name' => 'cong-van.pdf', 'registration_letter_mime' => 'application/pdf', 'registration_letter_size' => 15]);
        }
        $this->actingAs($account, 'submitter');

        return $account;
    }
}
